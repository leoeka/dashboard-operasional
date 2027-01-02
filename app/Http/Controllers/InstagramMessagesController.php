<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Services\Instagram\ContentStudio;
use App\Services\Instagram\MetaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Kotak masuk DM Instagram. Tim membaca percakapan, meminta saran balasan
 * dari Claude, lalu mengirim sendiri. Tidak ada balasan otomatis: aturan Meta
 * mewajibkan jalur ke manusia, dan balasan hanya boleh dalam 24 jam sejak
 * pesan terakhir pelanggan.
 */
class InstagramMessagesController extends Controller
{
    public const WINDOW_HOURS = 24;

    public function index(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        if (!$brand->isConnected()) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', 'Hubungkan akun Instagram brand ini dulu.');
        }

        $conversations = [];
        $selected = null;
        $messages = [];
        $error = null;

        try {
            $rows = $meta->get($brand->ig_user_id . '/conversations', $brand->ig_access_token, [
                'platform' => 'instagram',
                'fields' => 'id,updated_time,participants,messages.limit(1){message,from,created_time}',
                'limit' => 25,
            ])['data'] ?? [];

            $conversations = collect($rows)->map(fn ($row) => $this->conversationSummary($brand, $row))->filter()->values()->all();

            $selected = collect($conversations)->firstWhere('id', (string) $request->query('c')) ?? ($conversations[0] ?? null);

            if ($selected) {
                $data = $meta->get($selected['id'], $brand->ig_access_token, [
                    'fields' => 'messages.limit(30){id,message,from,created_time}',
                ]);

                $messages = collect($data['messages']['data'] ?? [])
                    ->map(fn ($m) => [
                        'id' => $m['id'] ?? null,
                        'text' => (string) ($m['message'] ?? ''),
                        'from_brand' => (string) ($m['from']['id'] ?? '') === (string) $brand->ig_user_id,
                        'username' => $m['from']['username'] ?? null,
                        'created_time' => $m['created_time'] ?? null,
                    ])
                    ->reverse() // Instagram mengirim dari yang terbaru.
                    ->values()
                    ->all();

                $lastFromCustomer = collect($messages)->where('from_brand', false)->last();
                $selected['window_open'] = $lastFromCustomer && filled($lastFromCustomer['created_time'])
                    && Carbon::parse($lastFromCustomer['created_time'])->gt(now()->subHours(self::WINDOW_HOURS));
            }
        } catch (ProviderException $e) {
            Log::warning('DM Instagram gagal dibaca.', $e->context() + ['brand_id' => $brand->id]);
            $error = $e->getMessage();
        }

        return view('instagram.messages', compact('brand', 'conversations', 'selected', 'messages', 'error'));
    }

    public function send(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        $data = $request->validate([
            'conversation_id' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-:=]+$/'],
            'recipient_id' => ['required', 'string', 'regex:/^\d+$/', 'max:40'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $back = redirect()->route('instagram.messages', [$brand, 'c' => $data['conversation_id']]);

        if (!$brand->isConnected()) {
            return $back->with('error', 'Hubungkan akun Instagram brand ini dulu.');
        }

        $payload = [
            'recipient' => json_encode(['id' => $data['recipient_id']]),
            'message' => json_encode(['text' => $data['message']]),
            'messaging_type' => 'RESPONSE',
        ];

        // Akun Instagram yang tersambung lewat Facebook Page mengirim DM atas nama Page,
        // memakai token Page (tersimpan saat Facebook dihubungkan di halaman Kanal posting).
        // Bila Page belum terhubung atau ditolak, coba lewat akun Instagram langsung.
        $attempts = [];
        $page = $brand->socialAccount('facebook');
        if ($page && filled($page->account_id) && filled($page->access_token)) {
            $attempts[] = [$page->account_id . '/messages', $page->access_token];
        }
        $attempts[] = [$brand->ig_user_id . '/messages', $brand->ig_access_token];

        $errors = [];
        $sent = false;
        foreach ($attempts as [$path, $token]) {
            $via = str_starts_with($path, (string) $brand->ig_user_id) ? 'akun Instagram' : 'Facebook Page';
            try {
                $meta->post($path, $token, $payload);
                $sent = true;
                break;
            } catch (ProviderException $e) {
                $errors[] = [$via, $e];
                Log::error('DM Instagram gagal dikirim.', $e->context() + ['brand_id' => $brand->id, 'via' => $via]);
            }
        }

        if (!$sent) {
            [, $last] = end($errors);
            $reasons = collect($errors)
                ->map(fn ($item) => 'lewat ' . $item[0] . ': ' . mb_strimwidth((string) ($item[1]->context()['detail'] ?? $item[1]->getMessage()), 0, 250, '…'))
                ->implode(' | ');

            return $back->withInput()->with('error', $last->getMessage()
                . ' Keterangan Meta (' . $reasons . ').'
                . ' Catatan: balasan hanya bisa dikirim dalam 24 jam sejak pesan terakhir pelanggan.');
        }

        return $back->with('success', 'Pesan terkirim.');
    }

    public function suggest(Request $request, InstagramBrand $brand, ContentStudio $studio)
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:3000'],
            'username' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $reply = $studio->suggestReply($brand, $data['text'], $data['username'] ?? null, null, 'dm');
        } catch (ProviderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['reply' => $reply]);
    }

    /** Ringkas satu percakapan; lawan bicara = peserta yang bukan akun brand. */
    private function conversationSummary(InstagramBrand $brand, array $row): ?array
    {
        if (blank($row['id'] ?? null)) {
            return null;
        }

        $other = collect($row['participants']['data'] ?? [])
            ->first(fn ($p) => (string) ($p['id'] ?? '') !== (string) $brand->ig_user_id
                && strtolower((string) ($p['username'] ?? '')) !== strtolower((string) $brand->ig_connected_username));
        $last = $row['messages']['data'][0] ?? null;

        return [
            'id' => (string) $row['id'],
            'recipient_id' => (string) ($other['id'] ?? ''),
            'username' => $other['username'] ?? 'pengguna',
            'updated_time' => $row['updated_time'] ?? null,
            'last_message' => mb_substr((string) ($last['message'] ?? ''), 0, 120),
        ];
    }
}

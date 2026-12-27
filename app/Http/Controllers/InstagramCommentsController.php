<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Services\Instagram\ContentStudio;
use App\Services\Instagram\InstagramInsights;
use App\Services\Instagram\MetaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Kelola komentar di postingan brand sendiri: baca, balas, sembunyikan,
 * hapus, dan minta saran balasan dari Claude. Setiap aksi dijalankan oleh
 * tim lewat tombol, tidak ada balasan otomatis.
 */
class InstagramCommentsController extends Controller
{
    public const COMMENT_FIELDS = 'id,text,username,timestamp,like_count,hidden,replies{id,text,username,timestamp}';

    public function index(Request $request, InstagramBrand $brand, InstagramInsights $insights, MetaClient $meta)
    {
        if (!$brand->isConnected()) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', 'Hubungkan akun Instagram brand ini dulu.');
        }

        $media = [];
        $selected = null;
        $comments = [];
        $error = null;

        try {
            $media = $insights->overview($brand, $request->boolean('refresh'))['media'];

            // Hanya postingan milik brand ini yang boleh dibuka.
            $selected = collect($media)->firstWhere('id', (string) $request->query('media'))
                ?? collect($media)->first(fn ($m) => ($m['comments'] ?? 0) > 0)
                ?? ($media[0] ?? null);

            if ($selected) {
                $comments = $meta->get($selected['id'] . '/comments', $brand->ig_access_token, [
                    'fields' => self::COMMENT_FIELDS,
                    'limit' => 50,
                ])['data'] ?? [];
            }
        } catch (ProviderException $e) {
            Log::warning('Komentar Instagram gagal dibaca.', $e->context() + ['brand_id' => $brand->id]);
            $error = $e->getMessage();
        }

        return view('instagram.comments', compact('brand', 'media', 'selected', 'comments', 'error'));
    }

    public function reply(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        $data = $this->validated($request, ['message' => ['required', 'string', 'max:2200']]);

        return $this->act($brand, $data['media_id'], 'Balasan terkirim.', fn () => $meta->post($data['comment_id'] . '/replies', $brand->ig_access_token, ['message' => $data['message']]));
    }

    public function hide(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        $data = $this->validated($request, ['hide' => ['required', 'boolean']]);
        $hide = filter_var($data['hide'], FILTER_VALIDATE_BOOLEAN);

        return $this->act($brand, $data['media_id'], $hide ? 'Komentar disembunyikan.' : 'Komentar ditampilkan lagi.',
            fn () => $meta->post($data['comment_id'], $brand->ig_access_token, ['hide' => $hide ? 'true' : 'false']));
    }

    public function destroy(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        $data = $this->validated($request);

        return $this->act($brand, $data['media_id'], 'Komentar dihapus.', fn () => $meta->delete($data['comment_id'], $brand->ig_access_token));
    }

    /** Saran balasan dari Claude, dikembalikan sebagai JSON untuk mengisi kotak balasan. */
    public function suggest(Request $request, InstagramBrand $brand, ContentStudio $studio)
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2200'],
            'username' => ['nullable', 'string', 'max:100'],
            'caption' => ['nullable', 'string', 'max:2200'],
        ]);

        try {
            $reply = $studio->suggestReply($brand, $data['text'], $data['username'] ?? null, $data['caption'] ?? null);
        } catch (ProviderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['reply' => $reply]);
    }

    private function validated(Request $request, array $extra = []): array
    {
        return $request->validate([
            'comment_id' => ['required', 'string', 'regex:/^\d+$/', 'max:40'],
            'media_id' => ['required', 'string', 'regex:/^\d+$/', 'max:40'],
        ] + $extra);
    }

    private function act(InstagramBrand $brand, string $mediaId, string $success, \Closure $call)
    {
        $back = redirect()->route('instagram.comments', [$brand, 'media' => $mediaId]);

        if (!$brand->isConnected()) {
            return $back->with('error', 'Hubungkan akun Instagram brand ini dulu.');
        }

        try {
            $call();
        } catch (ProviderException $e) {
            Log::warning('Aksi komentar Instagram gagal.', $e->context() + ['brand_id' => $brand->id]);

            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', $success);
    }
}

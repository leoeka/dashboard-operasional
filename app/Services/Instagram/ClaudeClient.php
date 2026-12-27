<?php

namespace App\Services\Instagram;

use App\Exceptions\ProviderException;
use App\Support\JsonRepair;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Pemanggil Claude API (Messages API) yang selalu meminta jawaban JSON.
 *
 * Kunci API dibaca dari config('services.anthropic.key') dan tidak pernah
 * dicatat; pesan galat dibersihkan oleh ProviderException.
 */
class ClaudeClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    /**
     * Mengirim satu permintaan dan mengembalikan JSON hasilnya sebagai array.
     *
     * @throws ProviderException
     */
    public function json(string $system, string $prompt, ?int $maxTokens = null): array
    {
        $key = (string) config('services.anthropic.key');
        if ($key === '') {
            throw ProviderException::missingKey('anthropic');
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => (string) config('services.anthropic.version'),
            ])
                ->acceptJson()
                ->timeout((int) config('services.anthropic.timeout', 120))
                ->post(self::ENDPOINT, [
                    'model' => (string) config('services.anthropic.model'),
                    'max_tokens' => $maxTokens ?? (int) config('services.anthropic.max_tokens', 8000),
                    'system' => $system,
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new ProviderException('anthropic', ProviderException::PROVIDER_UNAVAILABLE, '', $e->getMessage());
        }

        if ($response->failed()) {
            throw ProviderException::fromResponse('anthropic', $response);
        }

        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        return $this->decode($text, (string) $response->json('stop_reason'));
    }

    private function decode(string $text, string $stopReason): array
    {
        $clean = trim($text);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = preg_replace('/\s*```$/', '', (string) $clean);

        // Ambil dari kurung kurawal pertama sampai terakhir bila ada teks pembuka.
        $start = strpos((string) $clean, '{');
        $fromFirstBrace = $start !== false ? substr((string) $clean, $start) : (string) $clean;
        $end = strrpos((string) $clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $clean = substr((string) $clean, $start, $end - $start + 1);
        }

        $data = json_decode((string) $clean, true);
        if (!is_array($data)) {
            // Jawaban terpotong: perbaiki dari kurung kurawal pertama sampai akhir teks.
            $data = json_decode(JsonRepair::closeTruncated($fromFirstBrace), true);
        }

        if (!is_array($data)) {
            $detail = $stopReason === 'max_tokens'
                ? 'Jawaban terpotong karena melebihi batas panjang.'
                : 'Jawaban bukan JSON yang sah.';
            throw ProviderException::invalidResponse('anthropic', $detail);
        }

        return $this->unescapeQuotes($data);
    }

    /**
     * Claude kadang meng-escape tanda kutip dua kali di dalam JSON, sehingga
     * setelah didekode teks masih memuat \"VILLA\". Bersihkan jadi "VILLA".
     */
    private function unescapeQuotes(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = str_replace('\\"', '"', $value);
            }
        });

        return $data;
    }
}

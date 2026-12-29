<?php

namespace App\Services\Article;

use App\Exceptions\ProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Pencarian Google lewat Gemini (grounding with Google Search).
 *
 * Gemini hanya dipakai untuk MENEMUKAN halaman kandidat; persentase kemiripan
 * dihitung sendiri oleh sistem dari teks halaman yang benar-benar dibuka.
 */
class GeminiSearch
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    /**
     * @param  list<string>  $sentences
     * @return list<array{url:string, title:string}>
     *
     * @throws ProviderException
     */
    public function findPagesContaining(array $sentences, string $title = ''): array
    {
        $key = (string) config('gemini.api_key');
        if ($key === '') {
            throw ProviderException::missingKey('gemini');
        }

        $quoted = implode("\n", array_map(fn ($s, $i) => ($i + 1) . '. "' . $s . '"', $sentences, array_keys($sentences)));
        $prompt = <<<PROMPT
        Gunakan Google Search untuk mencari halaman web yang memuat kalimat berikut (persis sama atau sangat mirip).
        Cari setiap kalimat secara terpisah memakai tanda kutip.
        Judul artikel asal (sebagai konteks): "{$title}"

        Kalimat:
        {$quoted}

        Jawab HANYA dengan JSON: {"sources":[{"url":"https://...","title":"judul halaman","sentence":1}]}
        Masukkan hanya halaman yang benar-benar memuat kalimat itu atau parafrase yang sangat dekat. Jika tidak ada, kembalikan {"sources":[]}.
        PROMPT;

        $model = (string) config('article_seo.similarity.gemini_model', 'gemini-3.6-flash');

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->acceptJson()
                ->timeout(90)
                ->post(sprintf(self::ENDPOINT, $model), [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'tools' => [['google_search' => (object) []]],
                ]);
        } catch (ConnectionException $e) {
            throw new ProviderException('gemini', ProviderException::PROVIDER_UNAVAILABLE, '', $e->getMessage());
        }

        if ($response->failed()) {
            throw ProviderException::fromResponse('gemini', $response);
        }

        $found = [];
        $add = function (string $url, string $title) use (&$found) {
            $url = trim($url);
            if (!preg_match('#^https?://#i', $url) || isset($found[$url])) {
                return;
            }
            $found[$url] = ['url' => $url, 'title' => trim($title)];
        };

        // 1) Sumber resmi dari grounding metadata (bisa berupa URL pengalihan Google).
        foreach ((array) $response->json('candidates.0.groundingMetadata.groundingChunks', []) as $chunk) {
            if (isset($chunk['web']['uri'])) {
                $add((string) $chunk['web']['uri'], (string) ($chunk['web']['title'] ?? ''));
            }
        }

        // 2) URL yang ditulis model di jawabannya.
        $text = collect((array) $response->json('candidates.0.content.parts', []))->pluck('text')->filter()->implode('');
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $data = json_decode($m[0], true);
            foreach ((array) ($data['sources'] ?? []) as $source) {
                if (is_array($source) && isset($source['url'])) {
                    $add((string) $source['url'], (string) ($source['title'] ?? ''));
                }
            }
        }

        return array_values($found);
    }
}

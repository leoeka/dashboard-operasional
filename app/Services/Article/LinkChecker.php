<?php

namespace App\Services\Article;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cek status HTTP link di artikel (ART-06).
 *
 * Redirect tidak diikuti (aman dari SSRF lewat pengalihan); kode 3xx dilaporkan
 * sebagai "dialihkan" beserta tujuannya. Kode 401/403/429 dibedakan dari link
 * rusak karena biasanya situs memblokir bot, bukan halamannya hilang.
 */
class LinkChecker
{
    private const UA = 'Mozilla/5.0 (compatible; DashboardOperasionalBot/1.0; +internal-link-check)';

    public function __construct(private PublicUrlGuard $guard)
    {
    }

    /**
     * @param  list<string>  $urls
     * @return array<string, array{state:string, code:?int, label:string, location?:string}>
     */
    public function check(array $urls): array
    {
        $max = (int) config('article_seo.link_check.max_links', 40);
        $timeout = (int) config('article_seo.link_check.timeout', 8);
        $urls = array_slice(array_values(array_unique(array_filter($urls))), 0, $max);

        $results = [];
        $safe = [];
        foreach ($urls as $url) {
            if ($this->guard->isSafe($url)) {
                $safe[] = $url;
            } else {
                $results[$url] = ['state' => 'error', 'code' => null, 'label' => 'Alamat tidak valid / tidak bisa dihubungi'];
            }
        }

        if ($safe === []) {
            return $results;
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn ($url) => $pool->as($url)->withHeaders(['User-Agent' => self::UA])->withOptions(['allow_redirects' => false])->timeout($timeout)->head($url),
            $safe
        ));

        // Sebagian server menolak HEAD; ulangi dengan GET untuk yang hasilnya meragukan.
        $retry = [];
        foreach ($safe as $url) {
            $response = $responses[$url] ?? null;
            if (!$response instanceof Response || in_array($response->status(), [400, 403, 404, 405, 501], true)) {
                $retry[] = $url;
                continue;
            }
            $results[$url] = $this->classify($response);
        }

        if ($retry !== []) {
            $second = Http::pool(fn (Pool $pool) => array_map(
                fn ($url) => $pool->as($url)->withHeaders(['User-Agent' => self::UA, 'Range' => 'bytes=0-2048'])->withOptions(['allow_redirects' => false])->timeout($timeout)->get($url),
                $retry
            ));
            foreach ($retry as $url) {
                $response = $second[$url] ?? null;
                $results[$url] = $response instanceof Response
                    ? $this->classify($response)
                    : ['state' => 'failed', 'code' => null, 'label' => 'Tidak merespons (timeout / koneksi gagal)'];
            }
        }

        return $results;
    }

    private function classify(Response $response): array
    {
        $code = $response->status();

        return match (true) {
            $code >= 200 && $code < 300 => ['state' => 'ok', 'code' => $code, 'label' => "Normal ({$code})"],
            $code >= 300 && $code < 400 => ['state' => 'redirect', 'code' => $code, 'label' => "Dialihkan ({$code})", 'location' => (string) $response->header('Location')],
            in_array($code, [404, 410], true) => ['state' => 'broken', 'code' => $code, 'label' => "Halaman tidak ditemukan ({$code})"],
            in_array($code, [401, 403, 429], true) => ['state' => 'blocked', 'code' => $code, 'label' => "Situs menolak pengecekan otomatis ({$code}); cek manual"],
            $code >= 500 => ['state' => 'error', 'code' => $code, 'label' => "Error server ({$code})"],
            default => ['state' => 'blocked', 'code' => $code, 'label' => "Respons tidak biasa ({$code}); cek manual"],
        };
    }
}

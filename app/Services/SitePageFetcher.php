<?php

namespace App\Services;

use App\Exceptions\ProviderException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Helper bersama untuk modul audit SEO: menyusun daftar halaman yang akan
 * diperiksa (homepage + halaman tambahan yang se-host & aman) dan mengambil
 * HTML-nya. Dipakai OnPageAuditService, TechnicalSeoService,
 * ContentExtractabilityService.
 */
class SitePageFetcher
{
    private const UA = 'Mozilla/5.0 (compatible; DashboardOperasionalBot/1.0; +internal-seo-audit)';
    private static array $lastRequestAt = [];

    /** @param  list<string>  $extraUrls @return list<string> */
    public function pages(string $baseUrl, array $extraUrls = [], int $max = 6): array
    {
        $base = $this->normalize($baseUrl, $baseUrl);
        if ($base === null) {
            return [];
        }

        $baseHost = strtolower((string) (parse_url($base, PHP_URL_HOST) ?? ''));
        $urls = [$base];

        foreach ($extraUrls as $candidate) {
            if (count($urls) >= $max) {
                break;
            }

            $url = $this->normalize((string) $candidate, $base);
            if ($url === null || in_array($url, $urls, true)) {
                continue;
            }
            if (strtolower((string) (parse_url($url, PHP_URL_HOST) ?? '')) !== $baseHost) {
                continue;
            }
            if (!CompetitorContentFetcher::isSafeUrl($url)) {
                continue;
            }

            $urls[] = $url;
        }

        return $urls;
    }

    public function html(string $url, int $timeout = 15): ?string
    {
        if (!CompetitorContentFetcher::isSafeUrl($url)) {
            return null;
        }

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 400, throw: false)
                ->withHeaders(['User-Agent' => self::UA])
                ->get($url);

            if (!$response->successful()) {
                return null;
            }

            $body = $response->body();

            return trim($body) === '' ? null : mb_substr($body, 0, 3 * 1024 * 1024);
        } catch (\Throwable $e) {
            Log::info('SitePageFetcher: gagal mengambil ' . ProviderException::sanitise($url), ['error' => ProviderException::sanitise($e->getMessage())]);
            return null;
        }
    }

    /**
     * GET mentah dengan hasil diagnostik. Internal-link mode mengikuti redirect
     * secara eksplisit agar tiap tujuan redirect tetap melewati proteksi SSRF.
     *
     * @return array{status:?int,error_type:?string,error_message:?string,duration_ms:int,attempts:int,final_url:string,redirects:int,response:?\Illuminate\Http\Client\Response}
     */
    public function rawGet(
        string $url,
        int $timeout = 12,
        bool $followRedirects = false,
        bool $retryTransient = false,
        bool $throttleByDomain = false,
    ): array
    {
        $startedAt = microtime(true);
        $currentUrl = $url;
        $attempts = 0;
        $redirects = 0;
        $response = null;
        $errorType = null;
        $errorMessage = null;
        $status = null;
        $retryCount = 0;

        while (true) {
            $safetyError = CompetitorContentFetcher::safetyErrorType($currentUrl, retryDns: false);
            if ($safetyError !== null) {
                $response = null;
                $status = null;
                $errorType = $safetyError;
                if ($safetyError === 'dns') {
                    $attempts++;
                }
                if ($safetyError !== 'dns' || !$retryTransient || $retryCount >= 2) {
                    $errorMessage = $safetyError === 'dns'
                        ? 'Host tidak berhasil di-resolve melalui DNS.'
                        : 'URL ditolak oleh pemeriksaan keamanan SSRF.';
                    break;
                }
                $retryCount++;
                usleep(1000000);
                continue;
            }

            if ($throttleByDomain) {
                $this->waitForDomain($currentUrl);
            }

            $attempts++;
            try {
                $response = Http::connectTimeout(10)
                    ->timeout($timeout)
                    ->withHeaders(['User-Agent' => self::UA])
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);
                $status = $response->status();
                $errorType = null;
                $errorMessage = null;

                if ($followRedirects && in_array($status, [301, 302, 303, 307, 308], true)) {
                    $location = trim((string) $response->header('Location'));
                    if ($location !== '' && $redirects < 5) {
                        $currentUrl = $this->resolveUrl($currentUrl, $location);
                        $redirects++;
                        continue;
                    }
                    if ($location !== '') {
                        $errorType = 'http_error';
                        $errorMessage = 'Batas 5 redirect terlampaui.';
                    } else {
                        $errorType = 'http_error';
                        $errorMessage = 'HTTP ' . $status . ' tanpa header Location.';
                    }
                }

                if ($status >= 400) {
                    $errorType = 'http_error';
                    $errorMessage = 'HTTP ' . $status . ($status === 403 ? ' — diblokir server.' : '.');
                    if ($retryTransient && ($status === 429 || $status >= 500) && $retryCount < 2) {
                        $retryCount++;
                        usleep(1000000);
                        continue;
                    }
                } elseif ($followRedirects && $status >= 300 && $errorType === null) {
                    $errorType = 'http_error';
                    $errorMessage = 'HTTP ' . $status . ' tidak menghasilkan URL akhir yang dapat diperiksa.';
                }
                break;
            } catch (\Throwable $e) {
                $errorType = $this->classifyRequestError($e);
                $errorMessage = ProviderException::sanitise($e->getMessage());
                $response = null;
                $status = null;
                if (!$retryTransient || !in_array($errorType, ['timeout', 'connection', 'dns'], true) || $retryCount >= 2) {
                    break;
                }
                $retryCount++;
                usleep(1000000);
            }
        }

        $result = [
            'status' => $status,
            'error_type' => $errorType,
            'error_message' => $errorMessage,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'attempts' => $attempts,
            'final_url' => $currentUrl,
            'redirects' => $redirects,
            'response' => $response,
        ];

        Log::info('SitePageFetcher: pemeriksaan URL selesai', [
            'url' => ProviderException::sanitise($url),
            'status' => $status,
            'error_type' => $errorType,
            'duration_ms' => $result['duration_ms'],
            'attempts' => $attempts,
            'final_url' => ProviderException::sanitise($currentUrl),
            'redirects' => $redirects,
        ]);

        return $result;
    }

    private function waitForDomain(string $url): void
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return;
        }

        $now = microtime(true);
        $last = self::$lastRequestAt[$host] ?? null;
        if ($last !== null && ($now - $last) < 0.4) {
            usleep((int) ((0.4 - ($now - $last)) * 1000000));
        }
        self::$lastRequestAt[$host] = microtime(true);
    }

    private function classifyRequestError(\Throwable $e): string
    {
        $message = strtolower($e->getMessage());
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout') || str_contains($message, 'cURL error 28')) {
            return 'timeout';
        }
        if (preg_match('/could not resolve|failed to resolve|name or service not known|getaddrinfo|no such host|dns/', $message)) {
            return 'dns';
        }
        if (str_contains($message, 'ssl') || str_contains($message, 'certificate') || str_contains($message, 'tls')) {
            return 'ssl';
        }

        return 'connection';
    }

    private function resolveUrl(string $baseUrl, string $reference): string
    {
        return (string) UriResolver::resolve(new Uri($baseUrl), new Uri($reference));
    }

    public function baseUrl(string $url): ?string
    {
        $normalized = $this->normalize($url, $url);
        if ($normalized === null) {
            return null;
        }

        $parts = parse_url($normalized);
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $parts['scheme'] . '://' . $parts['host'] . $port;
    }

    private function normalize(?string $url, string $baseUrl): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (str_starts_with($url, '/')) {
            $url = rtrim($baseUrl, '/') . $url;
        } elseif (!preg_match('#^https?://#i', $url)) {
            if (!str_contains($url, '.') || str_contains($url, ' ')) {
                return null;
            }
            $url = 'https://' . $url;
        }

        return preg_match('#^https?://[^\s]+$#i', $url) ? $url : null;
    }
}

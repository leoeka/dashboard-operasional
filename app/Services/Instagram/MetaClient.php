<?php

namespace App\Services\Instagram;

use App\Exceptions\ProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien Graph API untuk Instagram API with Unified Login
 * (Facebook Login for Business, host graph.facebook.com).
 *
 * Alur: authorizeUrl() → Meta mengembalikan ?code ke redirect URI →
 * exchangeCode() → assignedAccounts() untuk ID akun Instagram.
 */
class MetaClient
{
    public const PROVIDER = 'meta';

    public function isConfigured(): bool
    {
        return filled(config('services.meta.app_id'))
            && filled(config('services.meta.app_secret'))
            && filled(config('services.meta.config_id'))
            && filled(config('services.meta.redirect_uri'));
    }

    public function authorizeUrl(string $state): string
    {
        $this->ensureConfigured();

        return 'https://www.facebook.com/' . $this->version() . '/dialog/oauth?' . http_build_query([
            'client_id' => config('services.meta.app_id'),
            'config_id' => config('services.meta.config_id'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'response_type' => 'code',
            'state' => $state,
        ]);
    }

    /**
     * Tukar kode dari Meta dengan access token.
     *
     * @return array{access_token:string, expires_at:?\Carbon\CarbonInterface}
     */
    public function exchangeCode(string $code): array
    {
        $this->ensureConfigured();

        $data = $this->request('oauth/access_token', [
            'client_id' => config('services.meta.app_id'),
            'client_secret' => config('services.meta.app_secret'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'code' => $code,
        ]);

        $token = (string) ($data['access_token'] ?? '');
        if ($token === '') {
            throw ProviderException::invalidResponse(self::PROVIDER, 'Meta tidak mengirim access token.');
        }

        $expiresIn = (int) ($data['expires_in'] ?? 0);

        return [
            'access_token' => $token,
            'expires_at' => $expiresIn > 0 ? now()->addSeconds($expiresIn) : null,
        ];
    }

    /**
     * Akun Instagram yang diberikan pengguna saat login.
     *
     * @return array<int, array{id:string, username:?string}>
     */
    public function assignedAccounts(string $token): array
    {
        $data = $this->get('me/assigned_instagram_accounts', $token, ['fields' => 'id,username']);

        return collect($data['data'] ?? [])
            ->filter(fn ($row) => filled($row['id'] ?? null))
            ->map(fn ($row) => ['id' => (string) $row['id'], 'username' => $row['username'] ?? null])
            ->values()
            ->all();
    }

    public function get(string $path, string $token, array $query = []): array
    {
        return $this->request($path, $query + ['access_token' => $token]);
    }

    public function post(string $path, string $token, array $params = []): array
    {
        return $this->request($path, $params + ['access_token' => $token], 'post');
    }

    public function delete(string $path, string $token): array
    {
        return $this->request($path, ['access_token' => $token], 'delete');
    }

    private function request(string $path, array $params, string $method = 'get'): array
    {
        $url = 'https://graph.facebook.com/' . $this->version() . '/' . ltrim($path, '/');

        try {
            $client = Http::timeout((int) config('services.meta.timeout', 30))->acceptJson();
            $response = match ($method) {
                'post' => $client->asForm()->post($url, $params),
                'delete' => $client->delete($url . '?' . http_build_query($params)),
                default => $client->get($url, $params),
            };
        } catch (ConnectionException $e) {
            throw ProviderException::fromThrowable(self::PROVIDER, $e);
        }

        if ($response->failed()) {
            throw $this->errorFrom($response);
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw ProviderException::invalidResponse(self::PROVIDER, 'Respons Meta bukan JSON.');
        }

        return $json;
    }

    /** Terjemahkan kode error Graph API ke pesan yang bisa dipahami tim. */
    private function errorFrom(Response $response): ProviderException
    {
        $error = (array) $response->json('error', []);
        $code = (int) ($error['code'] ?? 0);
        $detail = 'HTTP ' . $response->status() . ': ' . ($error['message'] ?? $response->body());

        [$type, $message] = match (true) {
            $code === 10 && str_contains(strtolower((string) ($error['message'] ?? '')), 'allowed window') => [ProviderException::INVALID_RESPONSE, 'Balasan ditolak karena di luar batas waktu balas dari Meta. Minta pelanggan mengirim pesan baru, lalu balas dalam 24 jam.'],
            $code === 190 => [ProviderException::AUTHENTICATION_FAILED, 'Koneksi Instagram sudah tidak berlaku. Klik "Hubungkan ulang" di halaman brand.'],
            in_array($code, [10, 200, 3], true) || ($code >= 200 && $code < 300) => [ProviderException::AUTHENTICATION_FAILED, 'Izin Instagram belum lengkap. Hubungkan ulang dan centang semua izin yang diminta.'],
            $code === 9004 => [ProviderException::INVALID_RESPONSE, 'Instagram tidak bisa mengambil file gambar/video dari server dashboard (error 9004). Biasanya karena alamat file tidak bisa dibuka publik atau diblokir firewall hosting.'],
            in_array($code, [4, 17, 32, 613], true) => [ProviderException::RATE_LIMITED, 'Instagram sedang membatasi jumlah permintaan. Coba lagi beberapa menit lagi.'],
            $response->status() >= 500 || in_array($code, [1, 2], true) => [ProviderException::PROVIDER_UNAVAILABLE, 'Instagram/Meta sedang tidak dapat dihubungi. Coba lagi beberapa saat.'],
            default => [ProviderException::INVALID_RESPONSE, 'Instagram menolak permintaan: ' . ($error['message'] ?? 'tanpa keterangan') . '.'],
        };

        return new ProviderException(self::PROVIDER, $type, $message, $detail, $response->status(), (string) $code);
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new ProviderException(
                self::PROVIDER,
                ProviderException::MISSING_API_KEY,
                'Pengaturan Meta belum lengkap. Isi META_APP_ID, META_APP_SECRET, META_CONFIG_ID, dan META_REDIRECT_URI di .env, lalu jalankan php artisan optimize:clear.'
            );
        }
    }

    private function version(): string
    {
        return (string) config('services.meta.graph_version', 'v26.0');
    }
}

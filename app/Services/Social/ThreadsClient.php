<?php

namespace App\Services\Social;

use App\Exceptions\ProviderException;
use App\Models\SocialAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Threads API: login (OAuth), token jangka panjang, dan pemanggilan API.
 */
class ThreadsClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.threads.app_id')) && filled(config('services.threads.app_secret')) && filled(config('services.threads.redirect_uri'));
    }

    public function authorizeUrl(string $state): string
    {
        return config('services.threads.auth_url') . '?' . http_build_query([
            'client_id' => config('services.threads.app_id'),
            'redirect_uri' => config('services.threads.redirect_uri'),
            'scope' => 'threads_basic,threads_content_publish',
            'response_type' => 'code',
            'state' => $state,
        ]);
    }

    /** @return array{access_token:string, expires_at:\Carbon\Carbon, user_id:string, username:?string} */
    public function exchangeCode(string $code): array
    {
        $short = $this->send('post', config('services.threads.graph_url') . '/oauth/access_token', [
            'client_id' => config('services.threads.app_id'),
            'client_secret' => config('services.threads.app_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('services.threads.redirect_uri'),
        ]);

        // Tukar token 1 jam dengan token 60 hari.
        $long = $this->send('get', config('services.threads.graph_url') . '/access_token', [
            'grant_type' => 'th_exchange_token',
            'client_secret' => config('services.threads.app_secret'),
            'access_token' => $short['access_token'],
        ]);

        $me = $this->get('me', $long['access_token'], ['fields' => 'id,username']);

        return [
            'access_token' => (string) $long['access_token'],
            'expires_at' => now()->addSeconds((int) ($long['expires_in'] ?? 5184000)),
            'user_id' => (string) ($me['id'] ?? $short['user_id'] ?? ''),
            'username' => $me['username'] ?? null,
        ];
    }

    /** Perpanjang token 60 hari lagi (dipanggil terjadwal sebelum kedaluwarsa). */
    public function refresh(SocialAccount $account): void
    {
        $data = $this->send('get', config('services.threads.graph_url') . '/refresh_access_token', [
            'grant_type' => 'th_refresh_token',
            'access_token' => $account->access_token,
        ]);
        $account->forceFill([
            'access_token' => $data['access_token'],
            'token_expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 5184000)),
        ])->save();
    }

    public function get(string $path, string $token, array $query = []): array
    {
        return $this->send('get', $this->api($path), $query + ['access_token' => $token]);
    }

    public function post(string $path, string $token, array $params = []): array
    {
        return $this->send('post', $this->api($path), $params + ['access_token' => $token]);
    }

    private function api(string $path): string
    {
        return rtrim((string) config('services.threads.graph_url'), '/') . '/' . config('services.threads.version', 'v1.0') . '/' . ltrim($path, '/');
    }

    private function send(string $method, string $url, array $params): array
    {
        try {
            $client = Http::timeout(60)->acceptJson();
            $response = $method === 'post' ? $client->asForm()->post($url, $params) : $client->get($url, $params);
        } catch (ConnectionException) {
            throw SocialError::message('threads', 'Threads tidak dapat dihubungi. Coba lagi beberapa saat.', ProviderException::PROVIDER_UNAVAILABLE);
        }

        $error = (array) $response->json('error', []);
        if ($response->failed() || $error !== []) {
            if ((int) ($error['code'] ?? 0) === 190) {
                throw SocialError::message('threads', 'Koneksi Threads sudah tidak berlaku. Hubungkan ulang di halaman Kanal posting.', ProviderException::AUTHENTICATION_FAILED);
            }
            throw SocialError::from('threads', $response, $error['message'] ?? null);
        }

        return (array) $response->json();
    }
}

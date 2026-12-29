<?php

namespace App\Services\Social;

use App\Exceptions\ProviderException;
use App\Models\SocialAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Login Google (OAuth) untuk channel YouTube dan pemanggilan YouTube Data API.
 */
class YouTubeClient
{
    public const SCOPES = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly';

    public function isConfigured(): bool
    {
        return filled(config('services.youtube.client_id')) && filled(config('services.youtube.client_secret')) && filled(config('services.youtube.redirect_uri'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.youtube.client_id'),
            'redirect_uri' => config('services.youtube.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code): array
    {
        return $this->token(['code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => config('services.youtube.redirect_uri')]);
    }

    public function freshToken(SocialAccount $account): string
    {
        if (!$account->accessTokenExpiringWithin(120)) {
            return $account->access_token;
        }
        if (blank($account->refresh_token)) {
            throw SocialError::message('youtube', 'Koneksi YouTube perlu diperbarui. Hubungkan ulang di halaman Kanal posting.', ProviderException::AUTHENTICATION_FAILED);
        }

        $data = $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $account->refresh_token]);
        $account->forceFill(['access_token' => $data['access_token'], 'token_expires_at' => $data['expires_at']])->save();

        return $data['access_token'];
    }

    public function channel(string $token): array
    {
        $response = $this->send(fn () => Http::timeout(30)->withToken($token)->acceptJson()
            ->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true']));

        return (array) (($response['items'] ?? [])[0] ?? []);
    }

    /** Jalankan request; ubah error Google menjadi pesan yang jelas. */
    public function send(callable $request): array
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw SocialError::message('youtube', 'YouTube tidak dapat dihubungi. Coba lagi beberapa saat.', ProviderException::PROVIDER_UNAVAILABLE);
        }

        if ($response->failed()) {
            $reason = (string) $response->json('error.errors.0.reason', '');
            $message = (string) $response->json('error.message', '');
            if (in_array($reason, ['quotaExceeded', 'uploadLimitExceeded', 'dailyLimitExceeded'], true)) {
                throw new ProviderException('youtube', ProviderException::QUOTA_EXHAUSTED, 'Kuota upload YouTube hari ini habis. Coba lagi besok.', $message, $response->status(), $reason);
            }
            if ($reason === 'youtubeSignupRequired') {
                throw SocialError::message('youtube', 'Akun Google ini belum punya channel YouTube. Buat channel dulu, lalu hubungkan ulang.', ProviderException::AUTHENTICATION_FAILED);
            }
            throw SocialError::from('youtube', $response, $message);
        }

        return (array) $response->json();
    }

    private function token(array $params): array
    {
        try {
            $response = Http::timeout(30)->asForm()->acceptJson()->post('https://oauth2.googleapis.com/token', $params + [
                'client_id' => config('services.youtube.client_id'),
                'client_secret' => config('services.youtube.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw SocialError::message('youtube', 'Google tidak dapat dihubungi. Coba lagi beberapa saat.', ProviderException::PROVIDER_UNAVAILABLE);
        }

        $data = (array) $response->json();
        if ($response->failed() || empty($data['access_token'])) {
            throw SocialError::message('youtube', 'Login Google ditolak' . (filled($data['error_description'] ?? null) ? ': ' . $data['error_description'] : '.') . ' Hubungkan ulang YouTube di halaman Kanal posting.', ProviderException::AUTHENTICATION_FAILED);
        }

        return [
            'access_token' => (string) $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 3600)),
        ];
    }
}

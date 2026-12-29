<?php

namespace App\Services\Social;

use App\Exceptions\ProviderException;
use App\Models\SocialAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * TikTok Login Kit + Content Posting API.
 *
 * Selama app belum lolos audit TikTok, semua posting lewat API hanya bisa
 * ke akun yang diset privat, dan tampil "hanya saya" (SELF_ONLY).
 */
class TikTokClient
{
    private const API = 'https://open.tiktokapis.com/v2/';

    public function isConfigured(): bool
    {
        return filled(config('services.tiktok.client_key')) && filled(config('services.tiktok.client_secret')) && filled(config('services.tiktok.redirect_uri'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
            'client_key' => config('services.tiktok.client_key'),
            'scope' => 'user.info.basic,video.publish',
            'response_type' => 'code',
            'redirect_uri' => config('services.tiktok.redirect_uri'),
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code): array
    {
        return $this->token(['code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => config('services.tiktok.redirect_uri')]);
    }

    /** Access token TikTok berlaku 24 jam; diperbarui otomatis memakai refresh token (berlaku 1 tahun). */
    public function freshToken(SocialAccount $account): string
    {
        if (!$account->accessTokenExpiringWithin(300)) {
            return $account->access_token;
        }

        $data = $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $account->refresh_token]);
        $account->forceFill([
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?: $account->refresh_token,
            'token_expires_at' => $data['expires_at'],
            'refresh_expires_at' => $data['refresh_expires_at'] ?? $account->refresh_expires_at,
        ])->save();

        return $data['access_token'];
    }

    public function userInfo(string $token): array
    {
        $response = $this->request('get', 'user/info/?fields=open_id,display_name,username,avatar_url', $token);

        return (array) ($response['data']['user'] ?? []);
    }

    /** Opsi privasi & batasan akun; wajib ditanyakan sebelum Direct Post. */
    public function creatorInfo(string $token): array
    {
        return (array) ($this->request('post', 'post/publish/creator_info/query/', $token, [])['data'] ?? []);
    }

    public function request(string $method, string $path, string $token, ?array $json = null): array
    {
        try {
            $client = Http::timeout(60)->withToken($token)->acceptJson();
            $response = $method === 'post'
                ? $client->withHeaders(['Content-Type' => 'application/json; charset=UTF-8'])->post(self::API . $path, $json ?? (object) [])
                : $client->get(self::API . $path);
        } catch (ConnectionException) {
            throw SocialError::message('tiktok', 'TikTok tidak dapat dihubungi. Coba lagi beberapa saat.', ProviderException::PROVIDER_UNAVAILABLE);
        }

        $error = (array) $response->json('error', []);
        $code = (string) ($error['code'] ?? 'ok');
        if ($response->failed() || $code !== 'ok') {
            throw $this->explain($response, $code, (string) ($error['message'] ?? ''));
        }

        return (array) $response->json();
    }

    private function token(array $params): array
    {
        try {
            $response = Http::timeout(30)->asForm()->acceptJson()->post(self::API . 'oauth/token/', $params + [
                'client_key' => config('services.tiktok.client_key'),
                'client_secret' => config('services.tiktok.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw SocialError::message('tiktok', 'TikTok tidak dapat dihubungi. Coba lagi beberapa saat.', ProviderException::PROVIDER_UNAVAILABLE);
        }

        $data = (array) $response->json();
        if ($response->failed() || empty($data['access_token'])) {
            throw SocialError::message('tiktok', 'Login TikTok gagal' . (filled($data['error_description'] ?? null) ? ': ' . $data['error_description'] : '.') . ' Hubungkan ulang di halaman Kanal posting.', ProviderException::AUTHENTICATION_FAILED);
        }

        return [
            'access_token' => (string) $data['access_token'],
            'refresh_token' => (string) ($data['refresh_token'] ?? ''),
            'open_id' => (string) ($data['open_id'] ?? ''),
            'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 86400)),
            'refresh_expires_at' => isset($data['refresh_expires_in']) ? now()->addSeconds((int) $data['refresh_expires_in']) : null,
        ];
    }

    private function explain($response, string $code, string $message): ProviderException
    {
        $friendly = match ($code) {
            'access_token_invalid', 'scope_not_authorized' => [ProviderException::AUTHENTICATION_FAILED, 'Koneksi TikTok sudah tidak berlaku atau izin posting belum diberikan. Hubungkan ulang di halaman Kanal posting.'],
            'unaudited_client_can_only_post_to_private_accounts' => [ProviderException::INVALID_RESPONSE, 'App TikTok belum lolos audit, jadi hanya bisa memposting ke akun TikTok yang diset PRIVAT. Ubah akun ke privat untuk uji coba, atau ajukan audit di TikTok for Developers.'],
            'url_ownership_unverified' => [ProviderException::INVALID_RESPONSE, 'Domain dashboard belum diverifikasi di TikTok for Developers (URL properties). Verifikasi domain tools.exitobalidigital.com dulu.'],
            'spam_risk_too_many_posts', 'spam_risk_user_banned_from_posting', 'reached_active_user_cap' => [ProviderException::RATE_LIMITED, 'TikTok membatasi jumlah posting akun ini untuk sementara. Coba lagi besok.'],
            'privacy_level_option_mismatch' => [ProviderException::INVALID_RESPONSE, 'Pilihan privasi tidak tersedia untuk akun TikTok ini. Pilih privasi lain di draf.'],
            'rate_limit_exceeded' => [ProviderException::RATE_LIMITED, 'TikTok sedang membatasi permintaan. Coba lagi beberapa menit lagi.'],
            default => null,
        };

        if ($friendly) {
            return new ProviderException('tiktok', $friendly[0], $friendly[1], "HTTP {$response->status()}: {$code} {$message}", $response->status(), $code);
        }

        return SocialError::from('tiktok', $response, trim("{$code} {$message}"));
    }
}

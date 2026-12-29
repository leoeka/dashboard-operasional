<?php

namespace App\Services\Social;

use App\Exceptions\ProviderException;
use App\Models\SocialAccount;
use Illuminate\Http\Client\Response;

/**
 * Pesan error yang bisa dipahami tim untuk API Facebook, Threads, TikTok, dan YouTube.
 */
class SocialError
{
    public static function from(string $platform, Response $response, ?string $platformMessage = null): ProviderException
    {
        $label = SocialAccount::labelFor($platform);
        $status = $response->status();
        $detail = "HTTP {$status}: " . mb_substr((string) $response->body(), 0, 500);
        $platformMessage = trim((string) $platformMessage);

        [$type, $message] = match (true) {
            $status === 401 => [ProviderException::AUTHENTICATION_FAILED, "Koneksi {$label} sudah tidak berlaku. Hubungkan ulang di halaman Kanal posting."],
            $status === 429 => [ProviderException::RATE_LIMITED, "{$label} sedang membatasi jumlah posting. Coba lagi nanti."],
            $status >= 500 => [ProviderException::PROVIDER_UNAVAILABLE, "{$label} sedang tidak dapat dihubungi. Coba lagi beberapa saat."],
            default => [ProviderException::INVALID_RESPONSE, "{$label} menolak posting" . ($platformMessage !== '' ? ": {$platformMessage}" : '.')],
        };

        return new ProviderException($platform, $type, $message, $detail, $status);
    }

    public static function message(string $platform, string $message, string $type = ProviderException::INVALID_RESPONSE): ProviderException
    {
        return new ProviderException($platform, $type, $message);
    }
}

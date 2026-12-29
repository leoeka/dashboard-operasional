<?php

namespace App\Services\Article;

use App\Services\CompetitorContentFetcher;

/**
 * Pintu cek URL publik (anti-SSRF) untuk modul artikel. Dibuat sebagai kelas
 * sendiri supaya tes bisa menggantinya tanpa akses DNS sungguhan.
 */
class PublicUrlGuard
{
    public function isSafe(string $url): bool
    {
        return CompetitorContentFetcher::isSafeUrl($url);
    }
}

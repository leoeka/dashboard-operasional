<?php

namespace App\Services\Article;

/**
 * Menentukan link internal / eksternal / lainnya dan alamat lengkapnya.
 */
class LinkClassifier
{
    /** Alamat absolut sebuah href, atau null bila tidak bisa diperiksa (anchor, mailto, relatif tanpa website). */
    public static function resolve(string $href, ?string $host): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|sms|whatsapp|javascript):/i', $href)) {
            return null;
        }
        if (str_starts_with($href, '//')) {
            return 'https:' . $href;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        if (!$host) {
            return null;
        }

        return 'https://' . $host . '/' . ltrim($href, '/');
    }

    public static function type(string $href, ?string $resolved, ?string $host): string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|sms|whatsapp|javascript):/i', $href)) {
            return 'other';
        }

        // Link relatif selalu internal, walau website belum diisi.
        if (!preg_match('#^(https?:)?//#i', $href)) {
            return 'internal';
        }

        $linkHost = preg_replace('/^www\./', '', strtolower((string) parse_url((string) $resolved, PHP_URL_HOST)));
        if ($host && $linkHost !== '' && ($linkHost === $host || str_ends_with($linkHost, '.' . $host))) {
            return 'internal';
        }

        return 'external';
    }
}

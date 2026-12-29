<?php

namespace App\Services\Article;

/**
 * Fungsi teks bersama: normalisasi, pemecahan kata/kalimat, dan pencocokan keyword.
 *
 * Pencocokan dilakukan pada teks yang sudah dinormalisasi (huruf kecil, tanda
 * baca jadi spasi) dengan batas kata, sehingga "seo" tidak cocok di dalam "seorang".
 */
class TextTools
{
    /** Kata umum yang diabaikan saat mengecek slug dan variasi keyword. */
    public const STOPWORDS = [
        'dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'dengan', 'atau', 'pada', 'ini', 'itu', 'adalah', 'cara', 'apa',
        'the', 'a', 'an', 'of', 'to', 'in', 'for', 'and', 'or', 'on', 'with', 'how', 'what',
    ];

    public static function normalize(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        $normal = self::normalize($text);

        return $normal === '' ? [] : explode(' ', $normal);
    }

    public static function wordCount(string $text): int
    {
        return count(self::words($text));
    }

    /** @return list<string> */
    public static function sentences(string $text): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($text === '') {
            return [];
        }

        // Pisah di tanda akhir kalimat yang diikuti spasi, apa pun huruf berikutnya
        // (penulis sering lupa huruf kapital setelah titik).
        $parts = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];

        return array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''));
    }

    /** Jumlah kemunculan frasa keyword (utuh, berbatas kata) di dalam teks. */
    public static function countPhrase(string $text, string $keyword): int
    {
        $haystack = self::normalize($text);
        $needle = self::normalize($keyword);
        if ($haystack === '' || $needle === '') {
            return 0;
        }

        return (int) preg_match_all('/(?<![\p{L}\p{N}])' . preg_quote($needle, '/') . '(?![\p{L}\p{N}])/u', $haystack);
    }

    public static function containsPhrase(string $text, string $keyword): bool
    {
        return self::countPhrase($text, $keyword) > 0;
    }

    /**
     * Variasi: semua kata penting keyword ada di teks (urutan bebas), tapi frasa
     * utuhnya tidak. Contoh: keyword "jasa website bali", teks "website untuk villa di Bali oleh jasa...".
     */
    public static function containsAllWords(string $text, string $keyword): bool
    {
        $words = array_values(array_diff(self::words($keyword), self::STOPWORDS));
        if ($words === []) {
            return false;
        }
        $have = array_flip(self::words($text));
        foreach ($words as $word) {
            if (!isset($have[$word])) {
                return false;
            }
        }

        return true;
    }

    /** Jumlah kalimat yang memuat semua kata penting keyword tanpa frasa utuhnya. */
    public static function countVariations(string $text, string $keyword): int
    {
        $count = 0;
        foreach (self::sentences($text) as $sentence) {
            if (!self::containsPhrase($sentence, $keyword) && self::containsAllWords($sentence, $keyword)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Shingle n-kata untuk perbandingan kemiripan.
     *
     * @return array<string, true>
     */
    public static function shingles(string $text, int $size = 5): array
    {
        $words = self::words($text);
        $set = [];
        $total = count($words);
        if ($total < $size) {
            if ($total > 0) {
                $set[implode(' ', $words)] = true;
            }

            return $set;
        }
        for ($i = 0; $i <= $total - $size; $i++) {
            $set[implode(' ', array_slice($words, $i, $size))] = true;
        }

        return $set;
    }

    public static function slugify(string $text): string
    {
        $slug = self::normalize($text);

        return trim((string) preg_replace('/\s+/', '-', $slug), '-');
    }
}

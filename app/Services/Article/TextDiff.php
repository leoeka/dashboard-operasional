<?php

namespace App\Services\Article;

/**
 * Perbandingan dua versi artikel per blok (heading/paragraf), dengan LCS.
 * Cukup untuk melihat bagian mana yang ditambah, dihapus, atau tetap.
 */
class TextDiff
{
    /**
     * @param  list<array{type:string, text:string}>  $old
     * @param  list<array{type:string, text:string}>  $new
     * @return list<array{op:string, type:string, text:string}> op: same|added|removed
     */
    public static function blocks(array $old, array $new): array
    {
        // Batasi agar tabel LCS tetap kecil pada artikel sangat panjang.
        $old = array_slice($old, 0, 600);
        $new = array_slice($new, 0, 600);

        $key = fn (array $b) => $b['type'] . '|' . TextTools::normalize($b['text']);
        $a = array_map($key, $old);
        $b = array_map($key, $new);
        $n = count($a);
        $m = count($b);

        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $out = [];
        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $out[] = ['op' => 'same'] + $new[$j];
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $out[] = ['op' => 'removed'] + $old[$i];
                $i++;
            } else {
                $out[] = ['op' => 'added'] + $new[$j];
                $j++;
            }
        }
        while ($i < $n) {
            $out[] = ['op' => 'removed'] + $old[$i++];
        }
        while ($j < $m) {
            $out[] = ['op' => 'added'] + $new[$j++];
        }

        return $out;
    }
}

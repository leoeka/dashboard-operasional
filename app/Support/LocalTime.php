<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Aplikasi menyimpan waktu dalam UTC (aman untuk perhitungan tagihan). Kelas ini
 * mengubah waktu tersimpan menjadi jam Bali (WITA) saat ditampilkan ke tim.
 */
class LocalTime
{
    public static function zone(): string
    {
        return (string) config('finance.timezone', 'Asia/Makassar');
    }

    /** Format waktu UTC (Carbon atau string) sebagai jam WITA, mis. "09 Des 2026 17.05 WITA". */
    public static function format(mixed $value = null, string $format = 'd M Y H.i'): string
    {
        if ($value === null || $value === '') {
            $time = now();
        } elseif ($value instanceof \DateTimeInterface) {
            $time = Carbon::instance($value);
        } else {
            try {
                $time = Carbon::parse((string) $value, config('app.timezone'));
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        return $time->copy()->timezone(self::zone())->locale('id')->translatedFormat($format) . ' WITA';
    }
}

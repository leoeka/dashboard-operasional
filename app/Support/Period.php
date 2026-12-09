<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Periode bulan yang dipilih lewat kalender di topbar. Disimpan di sesi
 * pengguna; bila belum dipilih, periode adalah bulan berjalan.
 */
class Period
{
    public const SESSION_KEY = 'periode';

    /** Awal bulan periode yang sedang dipakai. */
    public static function start(): Carbon
    {
        $value = session(self::SESSION_KEY);

        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfMonth();
        }

        return now()->startOfMonth();
    }

    public static function end(): Carbon
    {
        return self::start()->endOfMonth();
    }

    public static function isCurrentMonth(): bool
    {
        return self::start()->isSameMonth(now());
    }

    public static function label(): string
    {
        return self::start()->locale('id')->translatedFormat('F Y');
    }
}

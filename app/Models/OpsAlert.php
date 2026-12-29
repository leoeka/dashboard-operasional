<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Notifikasi internal tim (renewal, approval, uptime, SSL, maintenance).
 * dedupe_key memastikan satu kejadian hanya menghasilkan satu notifikasi.
 */
class OpsAlert extends Model
{
    protected $fillable = ['type', 'level', 'title', 'message', 'url', 'dedupe_key', 'read_at', 'emailed_at'];

    protected $casts = [
        'read_at' => 'datetime',
        'emailed_at' => 'datetime',
    ];

    /** Buat notifikasi bila belum ada untuk kunci yang sama. Mengembalikan null bila sudah ada. */
    public static function raise(string $key, string $type, string $title, ?string $message = null, string $level = 'info', ?string $url = null): ?self
    {
        if (self::where('dedupe_key', $key)->exists()) {
            return null;
        }

        try {
            return self::create(['dedupe_key' => $key, 'type' => $type, 'title' => $title, 'message' => $message, 'level' => $level, 'url' => $url]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    public function levelColor(): string
    {
        return ['danger' => 'red', 'warning' => 'amber'][$this->level] ?? 'blue';
    }
}

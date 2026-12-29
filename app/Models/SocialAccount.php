<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Akun platform lain (Facebook Page, Threads, TikTok, YouTube) milik satu brand Instagram.
 * Token disimpan terenkripsi dan tidak pernah ditampilkan.
 */
class SocialAccount extends Model
{
    public const PLATFORMS = ['facebook', 'threads', 'tiktok', 'youtube'];

    protected $fillable = [
        'instagram_brand_id', 'platform', 'account_id', 'account_name', 'access_token', 'refresh_token',
        'token_expires_at', 'refresh_expires_at', 'meta', 'default_enabled', 'connected_by',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'token_expires_at' => 'datetime',
        'refresh_expires_at' => 'datetime',
        'meta' => 'array',
        'default_enabled' => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(InstagramBrand::class, 'instagram_brand_id');
    }

    public function label(): string
    {
        return self::labelFor($this->platform);
    }

    public static function labelFor(string $platform): string
    {
        return ['facebook' => 'Facebook', 'threads' => 'Threads', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'][$platform] ?? ucfirst($platform);
    }

    public function accessTokenExpiringWithin(int $seconds): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->lte(now()->addSeconds($seconds));
    }
}

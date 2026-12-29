<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Status posting satu draf ke satu platform lain.
 *
 * waiting    : menunggu konten tayang di Instagram
 * queued     : antre diposting
 * processing : platform sedang memproses media
 * published  : sudah tayang
 * failed     : gagal (bisa dicoba lagi)
 * skipped    : tidak diposting (format tidak didukung platform, atau akun terputus)
 */
class SocialCrosspost extends Model
{
    public const WAITING = 'waiting';
    public const QUEUED = 'queued';
    public const PROCESSING = 'processing';
    public const PUBLISHED = 'published';
    public const FAILED = 'failed';
    public const SKIPPED = 'skipped';

    protected $fillable = [
        'instagram_content_draft_id', 'platform', 'status', 'settings', 'remote_id', 'permalink',
        'state', 'error', 'attempts', 'published_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'state' => 'array',
        'published_at' => 'datetime',
    ];

    public function draft(): BelongsTo
    {
        return $this->belongsTo(InstagramContentDraft::class, 'instagram_content_draft_id');
    }

    public function label(): string
    {
        return SocialAccount::labelFor($this->platform);
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            self::WAITING => ['Menunggu Instagram tayang', 'slate'],
            self::QUEUED => ['Antre', 'blue'],
            self::PROCESSING => ['Sedang diproses', 'blue'],
            self::PUBLISHED => ['Tayang', 'emerald'],
            self::FAILED => ['Gagal', 'red'],
            self::SKIPPED => ['Dilewati', 'slate'],
            default => [$this->status, 'slate'],
        };
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::QUEUED, self::PROCESSING], true);
    }
}

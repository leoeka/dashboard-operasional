<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstagramContentDraft extends Model
{
    public const FORMATS = [
        'reel' => 'Reels',
        'carousel' => 'Carousel',
        'single' => 'Foto tunggal',
        'story' => 'Story',
    ];

    public const GOALS = [
        'awareness' => 'Dikenal lebih luas',
        'engagement' => 'Interaksi (like, komentar, simpan)',
        'leads' => 'Calon klien (DM / WhatsApp)',
        'sales' => 'Penjualan / booking',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';

    protected $fillable = [
        'instagram_brand_id', 'format', 'goal', 'topic', 'hook_options', 'hook', 'script',
        'caption', 'hashtags', 'visual_notes', 'status', 'created_by', 'approved_by', 'approved_at',
    ];

    public const PUBLISH_SCHEDULED = 'scheduled';
    public const PUBLISH_QUEUED = 'queued';
    public const PUBLISH_PROCESSING = 'processing';
    public const PUBLISH_PUBLISHED = 'published';
    public const PUBLISH_FAILED = 'failed';

    protected $casts = [
        'hook_options' => 'array',
        'hook_scores' => 'array',
        'approved_at' => 'datetime',
        'media_paths' => 'array',
        'ig_child_container_ids' => 'array',
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
    ];

    /** Hapus draf beserta file gambar/videonya. Postingan yang sudah tayang di Instagram tidak ikut terhapus. */
    public function deleteWithMedia(): void
    {
        foreach ($this->media_paths ?? [] as $path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
        }
        \Illuminate\Support\Facades\Storage::disk('public')->deleteDirectory('instagram/drafts/' . $this->id);

        $this->delete();
    }

    public function isScheduled(): bool
    {
        return $this->publish_status === self::PUBLISH_SCHEDULED;
    }

    public function isPublished(): bool
    {
        return $this->publish_status === self::PUBLISH_PUBLISHED;
    }

    /** Sedang diantre atau diproses Instagram: jangan izinkan posting ganda. */
    public function isPublishing(): bool
    {
        return in_array($this->publish_status, [self::PUBLISH_QUEUED, self::PUBLISH_PROCESSING], true);
    }

    /** Caption final yang dikirim ke Instagram: caption + hashtag, maks. 2.200 karakter. */
    public function publishCaption(): string
    {
        $text = trim((string) $this->caption);
        if (filled($this->hashtags)) {
            $text .= "\n\n" . trim((string) $this->hashtags);
        }

        return mb_substr($text, 0, 2200);
    }

    public function brand()
    {
        return $this->belongsTo(InstagramBrand::class, 'instagram_brand_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function formatLabel(): string
    {
        return self::FORMATS[$this->format] ?? $this->format;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function crossposts()
    {
        return $this->hasMany(SocialCrosspost::class)->orderBy('id');
    }
}

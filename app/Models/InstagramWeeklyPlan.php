<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstagramWeeklyPlan extends Model
{
    public const STATUS_GENERATING = 'generating';
    public const STATUS_READY = 'ready';
    public const STATUS_FAILED = 'failed';
    public const STATUS_APPROVED = 'approved';

    protected $fillable = [
        'instagram_brand_id', 'week_start', 'goal', 'summary', 'days', 'status', 'error',
        'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'week_start' => 'date',
        'days' => 'array',
        'approved_at' => 'datetime',
        'review' => 'array',
        'reviewed_at' => 'datetime',
    ];

    /** Penilaian Claude untuk satu hari (berdasarkan nomor hari), atau null. */
    public function reviewFor(int $day): ?array
    {
        return collect($this->review['days'] ?? [])->firstWhere('day', $day);
    }

    public function brand()
    {
        return $this->belongsTo(InstagramBrand::class, 'instagram_brand_id');
    }

    public function isGenerating(): bool
    {
        return $this->status === self::STATUS_GENERATING;
    }

    public function weekLabel(): string
    {
        $start = $this->week_start->copy()->locale('id');

        return $start->translatedFormat('d M') . ' – ' . $start->copy()->addDays(6)->translatedFormat('d M Y');
    }
}

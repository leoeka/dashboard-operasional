<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu salinan hasil analisa SEO lama, dibuat tepat sebelum analisa ulang dimulai.
 * Lihat App\Services\SeoAnalysisHistory.
 */
class SeoAnalysisRun extends Model
{
    protected $fillable = [
        'project_id',
        'snapshot',
        'analyzed_at',
        'archived_at',
        'archived_by',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'analyzed_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /** Label untuk dropdown riwayat, mis. "20 Nov 2026 14.05". */
    public function label(): string
    {
        return ($this->analyzed_at ?? $this->archived_at)->copy()
            ->timezone(config('finance.timezone', 'Asia/Makassar'))
            ->locale('id')
            ->translatedFormat('d M Y H.i') . ' WITA';
    }
}

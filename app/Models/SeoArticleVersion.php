<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Salinan artikel pada satu waktu (ART-09). Tidak pernah diubah setelah dibuat.
 */
class SeoArticleVersion extends Model
{
    protected $fillable = [
        'seo_article_id', 'version', 'title', 'main_keyword', 'secondary_keywords',
        'meta_title', 'meta_description', 'slug', 'content_html', 'score', 'summary', 'note', 'user_id',
    ];

    protected $casts = [
        'secondary_keywords' => 'array',
        'summary' => 'array',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(SeoArticle::class, 'seo_article_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return list<string> */
    public function secondaryKeywords(): array
    {
        return collect($this->secondary_keywords ?? [])
            ->map(fn ($row) => is_array($row) ? (string) ($row['keyword'] ?? '') : (string) $row)
            ->filter()
            ->values()
            ->all();
    }
}

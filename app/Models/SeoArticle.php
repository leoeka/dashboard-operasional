<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu artikel yang diperiksa Article SEO Checker.
 */
class SeoArticle extends Model
{
    public const SIMILARITY_QUEUED = 'queued';
    public const SIMILARITY_RUNNING = 'running';
    public const SIMILARITY_DONE = 'done';
    public const SIMILARITY_FAILED = 'failed';

    protected $fillable = [
        'title', 'website', 'article_type', 'main_keyword', 'secondary_keywords',
        'meta_title', 'meta_description', 'slug', 'source_url', 'content_html',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'secondary_keywords' => 'array',
        'last_report' => 'array',
        'link_status' => 'array',
        'similarity_result' => 'array',
        'last_checked_at' => 'datetime',
        'link_checked_at' => 'datetime',
        'similarity_checked_at' => 'datetime',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(SeoArticleVersion::class)->orderByDesc('version');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return list<array{keyword:string, source:string}> */
    public function secondaryList(): array
    {
        return collect($this->secondary_keywords ?? [])
            ->map(fn ($row) => is_array($row)
                ? ['keyword' => trim((string) ($row['keyword'] ?? '')), 'source' => ($row['source'] ?? 'tim') === 'saran' ? 'saran' : 'tim']
                : ['keyword' => trim((string) $row), 'source' => 'tim'])
            ->filter(fn ($row) => $row['keyword'] !== '')
            ->unique(fn ($row) => mb_strtolower($row['keyword']))
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function secondaryBySource(string $source): array
    {
        return collect($this->secondaryList())->where('source', $source)->pluck('keyword')->all();
    }

    public function profileKey(): string
    {
        return array_key_exists((string) $this->article_type, config('article_seo.profiles', [])) ? (string) $this->article_type : 'blog';
    }

    public function profile(): array
    {
        return config('article_seo.profiles.' . $this->profileKey());
    }

    /** Host website tanpa "www.", dipakai untuk membedakan link internal dan eksternal. */
    public function host(): ?string
    {
        $value = trim((string) $this->website);
        if ($value === '') {
            $value = (string) parse_url((string) $this->source_url, PHP_URL_HOST);
        }
        if ($value === '') {
            return null;
        }
        if (!str_contains($value, '://')) {
            $value = 'https://' . $value;
        }
        $host = strtolower((string) parse_url($value, PHP_URL_HOST));

        return $host === '' ? null : preg_replace('/^www\./', '', $host);
    }

    public function isCheckingSimilarity(): bool
    {
        return in_array($this->similarity_status, [self::SIMILARITY_QUEUED, self::SIMILARITY_RUNNING], true);
    }

    public function scoreColor(): string
    {
        return match (true) {
            $this->last_score === null => 'slate',
            $this->last_score >= 85 => 'emerald',
            $this->last_score >= 60 => 'amber',
            default => 'red',
        };
    }
}

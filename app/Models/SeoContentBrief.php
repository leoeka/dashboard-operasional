<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Content brief dan outline (ART-08). Hasil AI adalah draf yang wajib ditinjau penulis.
 */
class SeoContentBrief extends Model
{
    public const INTENTS = [
        'informational' => 'Informasi (ingin tahu / belajar)',
        'commercial' => 'Pertimbangan (membandingkan sebelum membeli)',
        'transactional' => 'Transaksi (siap membeli / memesan)',
        'navigational' => 'Navigasi (mencari brand / halaman tertentu)',
    ];

    protected $fillable = [
        'main_keyword', 'secondary_keywords', 'audience', 'intent', 'website', 'notes', 'brief', 'seo_article_id', 'user_id',
    ];

    protected $casts = [
        'secondary_keywords' => 'array',
        'brief' => 'array',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(SeoArticle::class, 'seo_article_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function intentLabel(): string
    {
        return self::INTENTS[$this->intent] ?? $this->intent;
    }

    /** @return list<array{level:string, text:string, points:list<string>}> */
    public function outline(): array
    {
        return collect($this->brief['outline'] ?? [])
            ->filter(fn ($row) => is_array($row) && trim((string) ($row['text'] ?? '')) !== '')
            ->map(fn ($row) => [
                'level' => in_array($row['level'] ?? '', ['h1', 'h2', 'h3'], true) ? $row['level'] : 'h2',
                'text' => trim((string) $row['text']),
                'points' => collect($row['points'] ?? [])->map(fn ($p) => trim((string) $p))->filter()->values()->all(),
            ])
            ->values()
            ->all();
    }

    /** Outline sebagai teks yang bisa diedit: "# H1", "## H2", "### H3", "- poin". */
    public function outlineText(): string
    {
        $lines = [];
        foreach ($this->outline() as $row) {
            $lines[] = str_repeat('#', (int) substr($row['level'], 1)) . ' ' . $row['text'];
            foreach ($row['points'] as $point) {
                $lines[] = '- ' . $point;
            }
        }

        return implode("\n", $lines);
    }

    /** Kebalikan outlineText(). */
    public static function parseOutlineText(string $text): array
    {
        $outline = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(#{1,3})\s*(.+)$/u', $line, $m)) {
                $outline[] = ['level' => 'h' . strlen($m[1]), 'text' => trim($m[2]), 'points' => []];
                continue;
            }
            $point = trim(preg_replace('/^[-*•]\s*/u', '', $line));
            if ($outline === []) {
                $outline[] = ['level' => 'h2', 'text' => $point, 'points' => []];
                continue;
            }
            $outline[array_key_last($outline)]['points'][] = $point;
        }

        return $outline;
    }
}

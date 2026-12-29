<?php

namespace App\Services\Article;

use App\Models\SeoArticle;
use App\Models\SeoArticleVersion;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan artikel: bersihkan HTML, jalankan pemeriksaan, simpan versi (ART-09).
 */
class ArticleWorkflow
{
    public function __construct(private HtmlSanitizer $sanitizer, private ArticleAnalyzer $analyzer)
    {
    }

    public function save(SeoArticle $article, array $data, ?int $userId, ?string $note = null): SeoArticle
    {
        $data['content_html'] = $this->sanitizer->clean($data['content_html'] ?? $article->content_html);
        $article->fill($data);
        if (!$article->exists) {
            $article->created_by = $userId;
        }
        $article->updated_by = $userId;

        return DB::transaction(function () use ($article, $userId, $note) {
            $article->save();
            $this->recheck($article);
            $this->snapshot($article, $userId, $note);

            return $article;
        });
    }

    /** Jalankan ulang pemeriksaan tanpa mengubah isi artikel. */
    public function recheck(SeoArticle $article): array
    {
        $report = $this->analyzer->analyze($article);
        $article->forceFill([
            'last_report' => $report,
            'last_score' => $report['score'],
            'last_checked_at' => now(),
        ])->save();

        return $report;
    }

    /** Simpan versi baru bila isi, keyword, atau metadata berbeda dari versi terakhir. */
    public function snapshot(SeoArticle $article, ?int $userId, ?string $note = null): ?SeoArticleVersion
    {
        $latest = $article->versions()->first();
        $fields = ['title', 'main_keyword', 'meta_title', 'meta_description', 'slug', 'content_html'];

        if ($latest) {
            $changed = collect($fields)->contains(fn ($f) => (string) $latest->{$f} !== (string) $article->{$f})
                || $latest->secondaryKeywords() !== collect($article->secondaryList())->pluck('keyword')->all();
            if (!$changed) {
                return null;
            }
        }

        $report = $article->last_report ?? [];
        $version = SeoArticleVersion::create([
            'seo_article_id' => $article->id,
            'version' => ($latest?->version ?? 0) + 1,
            'title' => $article->title,
            'main_keyword' => $article->main_keyword,
            'secondary_keywords' => $article->secondaryList(),
            'meta_title' => $article->meta_title,
            'meta_description' => $article->meta_description,
            'slug' => $article->slug,
            'content_html' => $article->content_html,
            'score' => $article->last_score,
            'summary' => [
                'words' => $report['stats']['words'] ?? 0,
                'review' => $report['summary']['review'] ?? 0,
                'keyword_count' => $report['keyword']['count'] ?? 0,
                'secondary_covered' => $report['secondary']['covered'] ?? 0,
                'secondary_total' => $report['secondary']['total'] ?? 0,
            ],
            'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null,
            'user_id' => $userId,
        ]);

        $max = (int) config('article_seo.max_versions', 30);
        $keep = $article->versions()->limit($max)->pluck('id');
        SeoArticleVersion::where('seo_article_id', $article->id)->whereNotIn('id', $keep)->delete();

        return $version;
    }
}

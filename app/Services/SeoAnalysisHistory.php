<?php

namespace App\Services;

use App\Jobs\AnalyzeAeoJob;
use App\Jobs\AnalyzeAiCrawlerAccessJob;
use App\Jobs\AnalyzeContentExtractabilityJob;
use App\Jobs\AnalyzeOnPageJob;
use App\Jobs\AnalyzePageSpeedJob;
use App\Jobs\AnalyzeStructuredDataJob;
use App\Jobs\AnalyzeTechnicalSeoJob;
use App\Jobs\GenerateKeywordRecommendationsJob;
use App\Models\Project;
use App\Models\ProjectSeo;
use App\Models\SeoAnalysisRun;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat analisa SEO.
 *
 * Sebelum "Generate Audit Baru" dijalankan ulang, hasil lama disalin utuh ke
 * tabel seo_analysis_runs, lalu hasil milik delapan pemeriksaan otomatis
 * dikosongkan dari proyek. Dengan begitu Workspace tidak pernah menampilkan
 * angka lama sebagai seolah-olah hasil baru, dan hasil lama tetap bisa dibuka.
 *
 * Data yang diisi manual atau lewat tombol terpisah (Search Console, GA4,
 * CTR gap, Semrush, kompetitor pilihan, PageSpeed kompetitor) TIDAK dikosongkan,
 * karena Generate Audit Baru tidak menjalankannya ulang. Semuanya tetap ikut
 * tersalin di riwayat.
 */
class SeoAnalysisHistory
{
    /** Delapan pemeriksaan yang dijalankan oleh Generate Audit Baru. */
    public const ANALYSIS_JOBS = [
        GenerateKeywordRecommendationsJob::class,
        AnalyzePageSpeedJob::class,
        AnalyzeAiCrawlerAccessJob::class,
        AnalyzeStructuredDataJob::class,
        AnalyzeOnPageJob::class,
        AnalyzeTechnicalSeoJob::class,
        AnalyzeContentExtractabilityJob::class,
        AnalyzeAeoJob::class,
    ];

    /** Kunci seo_requirements yang ditulis ulang oleh kedelapan pemeriksaan itu. */
    public const RESULT_KEYS = [
        'ai_recommendations',
        'ai_identified_topics',
        'pagespeed',
        'ai_crawler_access',
        'structured_data',
        'onpage_audit',
        'technical_seo',
        'content_extractability',
        'aeo_audit',
    ];

    /**
     * Arsipkan hasil lama (jika ada) lalu kosongkan hasil yang akan dibuat ulang.
     * Mengembalikan baris riwayat yang dibuat, atau null bila belum ada hasil.
     */
    public function archiveAndReset(Project $project, ?int $userId = null): ?SeoAnalysisRun
    {
        return DB::transaction(function () use ($project, $userId) {
            $seo = $project->fresh()->seo_requirements ?? [];

            if (! $this->hasResults($seo)) {
                return null;
            }

            $run = SeoAnalysisRun::create([
                'project_id' => $project->id,
                'snapshot' => $seo,
                'analyzed_at' => $this->latestAnalyzedAt($seo),
                'archived_at' => now(),
                'archived_by' => $userId,
            ]);

            $project->update(['seo_requirements' => Arr::except($seo, self::RESULT_KEYS)]);

            return $run;
        });
    }

    public function hasResults(array $seo): bool
    {
        foreach (self::RESULT_KEYS as $key) {
            if (! empty($seo[$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ganti data SEO proyek (hanya di memori, tidak disimpan) dengan salinan riwayat,
     * supaya Workspace dan PDF membaca hasil lama tanpa kode tampilan terpisah.
     */
    public function applyRun(Project $project, int|string|null $runId): ?SeoAnalysisRun
    {
        if (blank($runId)) {
            return null;
        }

        /** @var SeoAnalysisRun $run */
        $run = $project->seoAnalysisRuns()->whereKey($runId)->firstOrFail();
        $snapshot = $run->snapshot ?? [];

        $project->setRelation('seo', new ProjectSeo([
            'project_id' => $project->id,
            'target_url' => $snapshot['target_url'] ?? null,
            'data' => $snapshot,
        ]));

        return $run;
    }

    /**
     * Progres pemeriksaan yang sedang berjalan, dibaca dari status yang
     * dilaporkan tiap job ke cache.
     *
     * @return array{total:int, done:int, failed:int, running:bool}
     */
    public function progress(Project $project): array
    {
        $statuses = collect(self::ANALYSIS_JOBS)
            ->map(fn (string $job) => Cache::get($job::cacheKey($project->id))['status'] ?? null);

        $active = $statuses->filter(fn ($status) => in_array($status, ['queued', 'running'], true))->count();

        return [
            'total' => count(self::ANALYSIS_JOBS),
            'done' => $statuses->filter(fn ($status) => $status === 'done')->count(),
            'failed' => $statuses->filter(fn ($status) => $status === 'failed')->count(),
            'running' => $active > 0,
        ];
    }

    private function latestAnalyzedAt(array $seo): ?Carbon
    {
        $dates = collect(self::RESULT_KEYS)
            ->map(fn ($key) => data_get($seo, "{$key}.analyzed_at") ?? data_get($seo, "{$key}.checked_at"))
            ->filter(fn ($value) => is_string($value) && $value !== '')
            ->map(function (string $value) {
                try {
                    return Carbon::parse($value);
                } catch (\Throwable) {
                    return null;
                }
            })
            ->filter();

        return $dates->isEmpty() ? null : $dates->max();
    }
}

<?php

namespace App\Jobs;

use App\Exceptions\ProviderException;
use App\Models\SeoArticle;
use App\Services\Article\ArticleWorkflow;
use App\Services\Article\SimilarityChecker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Cek kemiripan konten di latar belakang (bisa 30–90 detik: cari di Google,
 * buka beberapa halaman, lalu dinilai Claude).
 */
class CheckArticleSimilarityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 280;
    public bool $deleteWhenMissingModels = true;

    public function __construct(public SeoArticle $article)
    {
    }

    public function handle(SimilarityChecker $checker, ArticleWorkflow $workflow): void
    {
        $article = $this->article;
        $article->forceFill(['similarity_status' => SeoArticle::SIMILARITY_RUNNING])->save();

        try {
            $result = $checker->check($article);
            $article->forceFill([
                'similarity_status' => SeoArticle::SIMILARITY_DONE,
                'similarity_result' => $result,
                'similarity_checked_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            $message = match (true) {
                $e instanceof ProviderException && $e->errorCode === ProviderException::MISSING_API_KEY => 'API key Gemini belum diisi di server.',
                $e instanceof ProviderException && in_array($e->errorCode, [ProviderException::QUOTA_EXHAUSTED, ProviderException::RATE_LIMITED], true) => 'Kuota/limit Gemini sedang habis. Coba lagi beberapa saat lagi.',
                $e instanceof ProviderException => 'Layanan pencarian sedang bermasalah. Coba lagi nanti.',
                $e instanceof \RuntimeException => $e->getMessage(),
                default => 'Terjadi kesalahan saat memeriksa.',
            };
            Log::warning('Cek kemiripan artikel gagal.', ['article_id' => $article->id, 'error' => ProviderException::sanitise($e->getMessage())]);

            $article->forceFill([
                'similarity_status' => SeoArticle::SIMILARITY_FAILED,
                'similarity_result' => ['error' => $message],
                'similarity_checked_at' => now(),
            ])->save();
        }

        // Perbarui checklist supaya status "cek kemiripan" ikut berubah.
        $workflow->recheck($article->fresh());
    }

    public function failed(\Throwable $e): void
    {
        $this->article->forceFill([
            'similarity_status' => SeoArticle::SIMILARITY_FAILED,
            'similarity_result' => ['error' => 'Pemeriksaan terhenti (timeout). Coba lagi.'],
        ])->save();
    }
}

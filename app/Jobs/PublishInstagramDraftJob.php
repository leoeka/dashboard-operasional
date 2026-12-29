<?php

namespace App\Jobs;

use App\Exceptions\ProviderException;
use App\Models\InstagramContentDraft;
use App\Services\Instagram\InstagramInsights;
use App\Services\Instagram\InstagramPublisher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Memposting satu draf ke Instagram. Kalau Instagram masih memproses media
 * (terutama video), job dilepas dan dicoba lagi 20 detik kemudian, sampai
 * kira-kira 7 menit.
 */
class PublishInstagramDraftJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Kalau draf/rencana dihapus saat masih di antrean, job dibuang tanpa error. */
    public bool $deleteWhenMissingModels = true;

    public int $tries = 20;

    public int $timeout = 120;

    public const RETRY_SECONDS = 20;

    public function __construct(public InstagramContentDraft $draft)
    {
    }

    public function handle(InstagramPublisher $publisher, InstagramInsights $insights): void
    {
        $draft = $this->draft->fresh();
        if (!$draft || $draft->isPublished() || $draft->publish_status === InstagramContentDraft::PUBLISH_FAILED) {
            return;
        }

        $draft->forceFill(['publish_status' => InstagramContentDraft::PUBLISH_PROCESSING])->save();

        try {
            $result = $publisher->advance($draft);
        } catch (ProviderException $e) {
            // Gangguan sementara sebelum tayang: coba lagi. Selain itu: gagal, jangan diulang otomatis.
            if ($e->isTransient() && blank($draft->fresh()->ig_media_id) && $this->attempts() < $this->tries) {
                $this->release(self::RETRY_SECONDS);

                return;
            }

            Log::warning('Posting Instagram gagal.', $e->context() + ['draft_id' => $draft->id]);
            $this->markFailed($draft, $e->getMessage());

            return;
        }

        if ($result === InstagramPublisher::WAIT) {
            $this->release(self::RETRY_SECONDS);

            return;
        }

        $insights->forget($draft->brand);

        // Instagram sudah tayang: lanjut ke Facebook/Threads/TikTok/YouTube yang dipilih.
        app(\App\Services\Social\CrosspostManager::class)->release($draft->fresh());
    }

    public function failed(\Throwable $e): void
    {
        $draft = $this->draft->fresh();
        if ($draft && !$draft->isPublished()) {
            $this->markFailed($draft, 'Instagram terlalu lama memproses media. Cek di aplikasi Instagram apakah postingan sudah tayang sebelum mencoba lagi.');
        }
    }

    private function markFailed(InstagramContentDraft $draft, string $message): void
    {
        $draft->forceFill([
            'publish_status' => InstagramContentDraft::PUBLISH_FAILED,
            'publish_error' => $message,
        ])->save();
    }
}

<?php

namespace App\Jobs;

use App\Exceptions\ProviderException;
use App\Models\SocialCrosspost;
use App\Services\Social\CrossPublisher;
use App\Services\Social\CrosspostManager;
use App\Services\Social\MediaSet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Memposting satu draf ke satu platform lain. Bila platform masih memproses
 * media, job dicoba lagi 30 detik kemudian (maks. ±15 menit).
 */
class CrosspostDraftJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public bool $deleteWhenMissingModels = true;
    public int $tries = 30;
    public int $timeout = 290; // di bawah --timeout=300 milik queue:work di server
    public const RETRY_SECONDS = 30;

    public function __construct(public SocialCrosspost $crosspost)
    {
    }

    public function handle(CrosspostManager $manager): void
    {
        $post = $this->crosspost->fresh(['draft.brand']);
        if (!$post || !in_array($post->status, [SocialCrosspost::QUEUED, SocialCrosspost::PROCESSING], true)) {
            return;
        }

        $account = $post->draft->brand->socialAccounts()->where('platform', $post->platform)->first();
        if (!$account) {
            $post->forceFill(['status' => SocialCrosspost::SKIPPED, 'error' => 'Akun ' . $post->label() . ' sudah tidak terhubung.'])->save();

            return;
        }

        $post->forceFill(['status' => SocialCrosspost::PROCESSING, 'attempts' => $post->attempts + 1])->save();

        try {
            $result = $manager->publisher($post->platform)->advance($post, new MediaSet($post->draft), $account);
        } catch (ProviderException $e) {
            if ($e->isTransient() && $this->attempts() < $this->tries) {
                $this->release(self::RETRY_SECONDS);

                return;
            }
            Log::warning('Posting lintas platform gagal.', $e->context() + ['crosspost_id' => $post->id]);
            $post->forceFill(['status' => SocialCrosspost::FAILED, 'error' => $e->getMessage()])->save();

            return;
        } catch (\Throwable $e) {
            Log::error('Posting lintas platform error.', ['crosspost_id' => $post->id, 'error' => ProviderException::sanitise($e->getMessage())]);
            $post->forceFill(['status' => SocialCrosspost::FAILED, 'error' => 'Terjadi kesalahan saat memposting ke ' . $post->label() . '.'])->save();

            return;
        }

        if ($result === CrossPublisher::WAIT) {
            $this->release(self::RETRY_SECONDS);

            return;
        }

        $post->forceFill(['status' => SocialCrosspost::PUBLISHED, 'published_at' => now(), 'error' => null, 'state' => null])->save();
    }

    public function failed(\Throwable $e): void
    {
        $post = $this->crosspost->fresh();
        if ($post && $post->status !== SocialCrosspost::PUBLISHED) {
            $post->forceFill(['status' => SocialCrosspost::FAILED, 'error' => $post->label() . ' terlalu lama memproses media. Cek akun ' . $post->label() . ' sebelum mencoba lagi.'])->save();
        }
    }
}

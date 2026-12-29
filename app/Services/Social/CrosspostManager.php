<?php

namespace App\Services\Social;

use App\Jobs\CrosspostDraftJob;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\SocialAccount;
use App\Models\SocialCrosspost;

/**
 * Mengatur posting lintas platform sebuah draf:
 * pilihan platform dicatat saat tim menekan "Posting", lalu dijalankan
 * setelah konten benar-benar tayang di Instagram.
 */
class CrosspostManager
{
    public function __construct(
        private FacebookPublisher $facebook,
        private ThreadsPublisher $threads,
        private TikTokPublisher $tiktok,
        private YouTubePublisher $youtube,
    ) {
    }

    public function publisher(string $platform): CrossPublisher
    {
        return match ($platform) {
            'facebook' => $this->facebook,
            'threads' => $this->threads,
            'tiktok' => $this->tiktok,
            'youtube' => $this->youtube,
            default => throw new \InvalidArgumentException("Platform {$platform} tidak dikenal."),
        };
    }

    /**
     * Catat platform yang dipilih (menggantikan pilihan sebelumnya yang belum tayang).
     *
     * @param  array<string, array>  $selected  platform => settings
     */
    public function prepare(InstagramContentDraft $draft, array $selected): void
    {
        $connected = $draft->brand->socialAccounts()->pluck('platform')->all();

        $draft->crossposts()->whereNotIn('status', [SocialCrosspost::PUBLISHED])->delete();
        $done = $draft->crossposts()->pluck('platform')->all();

        foreach ($selected as $platform => $settings) {
            if (!in_array($platform, $connected, true) || in_array($platform, $done, true)) {
                continue;
            }
            $draft->crossposts()->create(['platform' => $platform, 'status' => SocialCrosspost::WAITING, 'settings' => $settings]);
        }
    }

    /** Dipanggil setelah Instagram tayang: jalankan semua platform yang menunggu. */
    public function release(InstagramContentDraft $draft): int
    {
        $media = new MediaSet($draft);
        $count = 0;

        foreach ($draft->crossposts()->where('status', SocialCrosspost::WAITING)->get() as $post) {
            $account = $draft->brand->socialAccounts()->where('platform', $post->platform)->first();
            $reason = !$account
                ? 'Akun ' . $post->label() . ' sudah tidak terhubung.'
                : ($draft->format === 'story' ? 'Story tidak dibagikan ke platform lain.' : $this->publisher($post->platform)->unsupportedReason($media, (string) $draft->format));

            if ($reason) {
                $post->forceFill(['status' => SocialCrosspost::SKIPPED, 'error' => $reason])->save();
                continue;
            }

            $post->forceFill(['status' => SocialCrosspost::QUEUED, 'error' => null])->save();
            CrosspostDraftJob::dispatch($post);
            $count++;
        }

        return $count;
    }

    public function retry(SocialCrosspost $post): void
    {
        $post->forceFill(['status' => SocialCrosspost::WAITING, 'error' => null, 'attempts' => 0])->save();
        if ($post->draft->isPublished()) {
            $this->release($post->draft);
        }
    }

    /**
     * Platform yang bisa dipilih di form posting, beserta catatan bila format tidak didukung.
     *
     * @return list<array{account:SocialAccount, note:?string}>
     */
    public function options(InstagramBrand $brand, InstagramContentDraft $draft): array
    {
        $notes = [
            'facebook' => null,
            'threads' => 'Caption dipotong maks. 500 karakter, tanpa blok hashtag.',
            'tiktok' => 'Video atau foto (tidak campur). Tanpa audit TikTok, hanya bisa ke akun privat.',
            'youtube' => 'Hanya video (jadi YouTube Shorts). Foto/carousel dilewati otomatis.',
        ];
        if ($draft->format === 'story') {
            return [];
        }

        return $brand->socialAccounts()->get()
            ->sortBy(fn ($a) => array_search($a->platform, SocialAccount::PLATFORMS, true))
            ->map(fn (SocialAccount $a) => ['account' => $a, 'note' => $notes[$a->platform] ?? null])
            ->values()
            ->all();
    }
}

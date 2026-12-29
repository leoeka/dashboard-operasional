<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialCrosspost;

interface CrossPublisher
{
    public const DONE = 'done';
    public const WAIT = 'wait';

    /** Alasan bila format/jenis media tidak didukung platform ini; null bila didukung. */
    public function unsupportedReason(MediaSet $media, string $format): ?string;

    /**
     * Jalankan langkah posting berikutnya. Mengembalikan DONE (tayang) atau WAIT
     * (platform masih memproses; panggil lagi nanti). State antar langkah
     * disimpan di $post->state supaya percobaan ulang tidak membuat posting ganda.
     *
     * @throws \App\Exceptions\ProviderException
     */
    public function advance(SocialCrosspost $post, MediaSet $media, SocialAccount $account): string;
}

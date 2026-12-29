<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialCrosspost;

/**
 * Direct Post ke TikTok: satu video, atau foto (1–35 gambar, otomatis diberi musik rekomendasi).
 * TikTok mengunduh file sendiri dari URL dashboard (domain harus terverifikasi di TikTok).
 */
class TikTokPublisher implements CrossPublisher
{
    public function __construct(private TikTokClient $tiktok, private CaptionAdapter $captions)
    {
    }

    public function unsupportedReason(MediaSet $media, string $format): ?string
    {
        return match (true) {
            $media->kind() === 'none' => 'Tidak ada media.',
            $media->kind() === 'mixed' => 'TikTok tidak menerima campuran foto dan video dalam satu postingan.',
            count($media->files) > 35 => 'Foto TikTok maksimal 35 gambar.',
            default => null,
        };
    }

    public function advance(SocialCrosspost $post, MediaSet $media, SocialAccount $account): string
    {
        $token = $this->tiktok->freshToken($account);
        $state = $post->state ?? [];

        if (empty($state['publish_id'])) {
            // TikTok mewajibkan cek opsi akun tepat sebelum posting.
            $creator = $this->tiktok->creatorInfo($token);
            $options = (array) ($creator['privacy_level_options'] ?? []);
            $privacy = (string) ($post->settings['privacy_level'] ?? '');
            if (!in_array($privacy, $options, true)) {
                $privacy = in_array('SELF_ONLY', $options, true) && count($options) === 1 ? 'SELF_ONLY' : '';
            }
            if ($privacy === '') {
                throw SocialError::message('tiktok', 'Pilihan privasi TikTok tidak tersedia untuk akun ini. Pilihan yang ada: ' . (implode(', ', $options) ?: '-') . '.');
            }

            $disclosure = [
                'brand_content_toggle' => false,
                'brand_organic_toggle' => (bool) ($post->settings['promote_own_business'] ?? true),
            ];

            if ($media->kind() === 'video') {
                $data = $this->tiktok->request('post', 'post/publish/video/init/', $token, [
                    'post_info' => [
                        'title' => $this->captions->tiktokVideo($post->draft),
                        'privacy_level' => $privacy,
                        'disable_comment' => (bool) ($creator['comment_disabled'] ?? false),
                        'disable_duet' => (bool) ($creator['duet_disabled'] ?? false),
                        'disable_stitch' => (bool) ($creator['stitch_disabled'] ?? false),
                    ] + $disclosure,
                    'source_info' => ['source' => 'PULL_FROM_URL', 'video_url' => $media->first()['url']],
                ]);
            } else {
                $text = $this->captions->tiktokPhoto($post->draft);
                $data = $this->tiktok->request('post', 'post/publish/content/init/', $token, [
                    'post_info' => [
                        'title' => $text['title'],
                        'description' => $text['description'],
                        'privacy_level' => $privacy,
                        'disable_comment' => (bool) ($creator['comment_disabled'] ?? false),
                        'auto_add_music' => true,
                    ] + $disclosure,
                    'source_info' => ['source' => 'PULL_FROM_URL', 'photo_cover_index' => 0, 'photo_images' => $media->urls()],
                    'post_mode' => 'DIRECT_POST',
                    'media_type' => 'PHOTO',
                ]);
            }

            $publishId = (string) ($data['data']['publish_id'] ?? '');
            if ($publishId === '') {
                throw SocialError::message('tiktok', 'TikTok tidak mengembalikan ID posting.');
            }
            $state = ['publish_id' => $publishId, 'privacy_level' => $privacy, 'username' => $creator['creator_username'] ?? ($account->meta['username'] ?? null)];
            $post->forceFill(['state' => $state])->save();
        }

        $status = (array) ($this->tiktok->request('post', 'post/publish/status/fetch/', $token, ['publish_id' => $state['publish_id']])['data'] ?? []);
        $current = (string) ($status['status'] ?? '');

        if ($current === 'FAILED') {
            $post->forceFill(['state' => null])->save();
            throw SocialError::message('tiktok', 'TikTok gagal memproses posting' . (filled($status['fail_reason'] ?? null) ? ': ' . $status['fail_reason'] : '.'));
        }
        if ($current !== 'PUBLISH_COMPLETE') {
            return self::WAIT;
        }

        // Nama field memang ditulis "publicaly" oleh TikTok.
        $id = (string) (($status['publicaly_available_post_id'] ?? [])[0] ?? '');
        $username = $state['username'] ?? null;
        $post->forceFill([
            'remote_id' => $id !== '' ? $id : $state['publish_id'],
            'permalink' => $id !== '' && $username ? "https://www.tiktok.com/@{$username}/video/{$id}" : null,
        ])->save();

        return self::DONE;
    }
}

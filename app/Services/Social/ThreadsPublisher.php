<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialCrosspost;

/**
 * Posting ke Threads: gambar, video, atau carousel (2–20 item, boleh campur foto & video).
 * Alurnya sama dengan Instagram: buat container, tunggu siap, lalu publish.
 */
class ThreadsPublisher implements CrossPublisher
{
    public function __construct(private ThreadsClient $threads, private CaptionAdapter $captions)
    {
    }

    public function unsupportedReason(MediaSet $media, string $format): ?string
    {
        if ($media->kind() === 'none') {
            return 'Tidak ada media.';
        }

        return count($media->files) > 20 ? 'Carousel Threads maksimal 20 item.' : null;
    }

    public function advance(SocialCrosspost $post, MediaSet $media, SocialAccount $account): string
    {
        $user = $account->account_id;
        $token = $account->access_token;
        $state = $post->state ?? [];
        $text = $this->captions->threads($post->draft);
        $save = function (array $changes) use ($post, &$state) {
            $state = array_merge($state, $changes);
            $post->forceFill(['state' => $state])->save();
        };

        if (empty($state['container_id'])) {
            if (count($media->files) > 1) {
                $children = $state['children'] ?? [];
                foreach (array_slice($media->files, count($children)) as $file) {
                    $child = $this->threads->post("{$user}/threads", $token, $this->mediaParams($file) + ['is_carousel_item' => 'true']);
                    $children[] = (string) $child['id'];
                    $save(['children' => $children]);
                }
                $container = $this->threads->post("{$user}/threads", $token, ['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'text' => $text]);
            } else {
                $container = $this->threads->post("{$user}/threads", $token, $this->mediaParams($media->first()) + ['text' => $text]);
            }
            $save(['container_id' => (string) $container['id']]);
        }

        $status = $this->threads->get($state['container_id'], $token, ['fields' => 'status,error_message']);
        $current = strtoupper((string) ($status['status'] ?? ''));
        if (in_array($current, ['ERROR', 'EXPIRED'], true)) {
            $post->forceFill(['state' => null])->save();
            throw SocialError::message('threads', 'Threads gagal memproses media' . (filled($status['error_message'] ?? null) ? ': ' . $status['error_message'] : '.'));
        }
        if ($current !== 'FINISHED' && $current !== 'PUBLISHED') {
            return self::WAIT;
        }

        $published = $this->threads->post("{$user}/threads_publish", $token, ['creation_id' => $state['container_id']]);
        $id = (string) $published['id'];
        $permalink = null;
        try {
            $permalink = $this->threads->get($id, $token, ['fields' => 'permalink'])['permalink'] ?? null;
        } catch (\Throwable) {
            // Permalink hanya pelengkap.
        }
        $post->forceFill(['remote_id' => $id, 'permalink' => $permalink])->save();

        return self::DONE;
    }

    private function mediaParams(array $file): array
    {
        return $file['video']
            ? ['media_type' => 'VIDEO', 'video_url' => $file['url']]
            : ['media_type' => 'IMAGE', 'image_url' => $file['url']];
    }
}

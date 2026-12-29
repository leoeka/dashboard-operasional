<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialCrosspost;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Posting ke Facebook Page: foto, beberapa foto (album di satu postingan), atau video.
 */
class FacebookPublisher implements CrossPublisher
{
    public function __construct(private CaptionAdapter $captions)
    {
    }

    public function unsupportedReason(MediaSet $media, string $format): ?string
    {
        return match ($media->kind()) {
            'none' => 'Tidak ada media.',
            'mixed' => 'Carousel berisi video belum didukung Facebook lewat API (hanya foto atau satu video).',
            default => null,
        };
    }

    public function advance(SocialCrosspost $post, MediaSet $media, SocialAccount $account): string
    {
        $page = $account->account_id;
        $token = $account->access_token;
        $message = $this->captions->facebook($post->draft);

        if ($media->kind() === 'video') {
            $video = $this->call('graph-video', "{$page}/videos", $token, [
                'file_url' => $media->first()['url'],
                'description' => $message,
            ]);
            $this->finish($post, (string) $video['id'], "https://www.facebook.com/{$page}/videos/{$video['id']}");

            return self::DONE;
        }

        if ($media->kind() === 'image') {
            $photo = $this->call('graph', "{$page}/photos", $token, ['url' => $media->first()['url'], 'message' => $message]);
            $postId = (string) ($photo['post_id'] ?? $photo['id']);
            $this->finish($post, $postId, "https://www.facebook.com/{$postId}");

            return self::DONE;
        }

        // Beberapa foto: unggah sebagai foto tidak tayang, lalu satukan di satu postingan.
        $state = $post->state ?? [];
        $ids = $state['photo_ids'] ?? [];
        foreach (array_slice($media->urls(), count($ids)) as $url) {
            $photo = $this->call('graph', "{$page}/photos", $token, ['url' => $url, 'published' => 'false']);
            $ids[] = (string) $photo['id'];
            $post->forceFill(['state' => array_merge($state, ['photo_ids' => $ids])])->save();
        }

        $params = ['message' => $message];
        foreach ($ids as $i => $id) {
            $params["attached_media[{$i}]"] = json_encode(['media_fbid' => $id]);
        }
        $feed = $this->call('graph', "{$page}/feed", $token, $params);
        $this->finish($post, (string) $feed['id'], "https://www.facebook.com/{$feed['id']}");

        return self::DONE;
    }

    private function call(string $host, string $path, string $token, array $params): array
    {
        $url = "https://{$host}.facebook.com/" . config('services.meta.graph_version', 'v26.0') . '/' . $path;
        try {
            $response = Http::timeout(120)->acceptJson()->asForm()->post($url, $params + ['access_token' => $token]);
        } catch (ConnectionException) {
            throw SocialError::message('facebook', 'Facebook tidak dapat dihubungi. Coba lagi beberapa saat.', \App\Exceptions\ProviderException::PROVIDER_UNAVAILABLE);
        }

        $error = (array) $response->json('error', []);
        if ($response->failed() || $error !== []) {
            if ((int) ($error['code'] ?? 0) === 190) {
                throw SocialError::message('facebook', 'Koneksi Facebook Page sudah tidak berlaku. Pilih ulang Page di halaman Kanal posting.', \App\Exceptions\ProviderException::AUTHENTICATION_FAILED);
            }
            throw SocialError::from('facebook', $response, $error['message'] ?? null);
        }

        return (array) $response->json();
    }

    private function finish(SocialCrosspost $post, string $id, string $permalink): void
    {
        $post->forceFill(['remote_id' => $id, 'permalink' => $permalink])->save();
    }
}

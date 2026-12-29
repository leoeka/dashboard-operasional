<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialCrosspost;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\Http;

/**
 * Upload video ke YouTube sebagai Shorts (video vertikal, maks. 3 menit).
 * Hanya untuk draf berupa satu video; foto tidak bisa diunggah ke YouTube.
 */
class YouTubePublisher implements CrossPublisher
{
    public function __construct(private YouTubeClient $youtube, private CaptionAdapter $captions)
    {
    }

    public function unsupportedReason(MediaSet $media, string $format): ?string
    {
        return $media->kind() === 'video' ? null : 'YouTube hanya untuk video (Shorts); foto dan carousel tidak diunggah.';
    }

    public function advance(SocialCrosspost $post, MediaSet $media, SocialAccount $account): string
    {
        $token = $this->youtube->freshToken($account);
        $file = $media->first();
        $path = $media->absolutePath($file);
        if (!is_file($path)) {
            throw SocialError::message('youtube', 'File video tidak ditemukan di server.');
        }

        $text = $this->captions->youtube($post->draft);
        $privacy = in_array($post->settings['privacy'] ?? '', ['public', 'unlisted', 'private'], true) ? $post->settings['privacy'] : 'public';
        $mime = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'mov' ? 'video/quicktime' : 'video/mp4';

        // 1) Mulai sesi upload (resumable) dan kirim metadata.
        $start = Http::timeout(60)->withToken($token)
            ->withHeaders(['X-Upload-Content-Length' => (string) filesize($path), 'X-Upload-Content-Type' => $mime])
            ->asJson()
            ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', [
                'snippet' => ['title' => $text['title'], 'description' => $text['description'], 'tags' => $text['tags'], 'categoryId' => '22'],
                'status' => ['privacyStatus' => $privacy, 'selfDeclaredMadeForKids' => false],
            ]);
        if ($start->failed() || $start->header('Location') === '') {
            $this->youtube->send(fn () => $start);
            throw SocialError::message('youtube', 'YouTube tidak memberikan alamat upload.');
        }

        // 2) Kirim file video.
        $video = $this->youtube->send(fn () => Http::timeout(280)->withToken($token)
            ->withBody(Utils::streamFor(fopen($path, 'r')), $mime)
            ->put($start->header('Location')));

        $id = (string) ($video['id'] ?? '');
        if ($id === '') {
            throw SocialError::message('youtube', 'Upload selesai tetapi YouTube tidak mengembalikan ID video.');
        }
        $post->forceFill(['remote_id' => $id, 'permalink' => "https://youtube.com/shorts/{$id}"])->save();

        return self::DONE;
    }
}

<?php

namespace App\Services\Instagram;

use App\Exceptions\ProviderException;
use App\Models\InstagramContentDraft;
use Illuminate\Support\Facades\Storage;

/**
 * Memposting draf yang sudah disetujui ke Instagram (Content Publishing API).
 *
 * Alurnya bertahap karena Instagram memproses media lebih dulu:
 *   1. (carousel) buat container tiap item, tunggu sampai FINISHED;
 *   2. buat container utama (foto / reels / story / carousel);
 *   3. tunggu container utama FINISHED;
 *   4. media_publish → postingan tayang.
 *
 * advance() menjalankan satu langkah setiap kali dipanggil dan mengembalikan
 * 'wait' bila Instagram masih memproses, supaya job bisa dicoba lagi nanti.
 * Media harus bisa diakses publik, jadi APP_URL wajib alamat yang bisa dibuka
 * Meta (alamat ngrok di lokal, domain asli di server).
 */
class InstagramPublisher
{
    public const WAIT = 'wait';
    public const DONE = 'done';

    private const VIDEO_EXTENSIONS = ['mp4', 'mov'];

    public function __construct(private MetaClient $meta)
    {
    }

    public function advance(InstagramContentDraft $draft): string
    {
        $brand = $draft->brand;
        if (!$brand || !$brand->isConnected()) {
            throw new ProviderException(MetaClient::PROVIDER, ProviderException::AUTHENTICATION_FAILED, 'Akun Instagram brand ini belum terhubung.');
        }

        $token = $brand->ig_access_token;
        $igId = $brand->ig_user_id;
        $files = array_values($draft->media_paths ?? []);

        if ($files === []) {
            throw $this->problem('Belum ada gambar atau video yang diunggah.');
        }

        $isCarousel = $draft->format !== 'story' && count($files) > 1;

        // 1. Item carousel.
        if ($isCarousel && empty($draft->ig_child_container_ids)) {
            $children = [];
            foreach ($files as $path) {
                $params = $this->isVideo($path)
                    ? ['media_type' => 'VIDEO', 'video_url' => $this->publicUrl($path)]
                    : ['image_url' => $this->publicUrl($path)];
                $children[] = $this->createContainer($igId, $token, $params + ['is_carousel_item' => 'true']);
            }
            $draft->forceFill(['ig_child_container_ids' => $children])->save();
        }

        // 2. Container utama.
        if (blank($draft->ig_container_id)) {
            if ($isCarousel) {
                foreach ($draft->ig_child_container_ids as $childId) {
                    if ($this->containerStatus($childId, $token) !== 'FINISHED') {
                        return self::WAIT;
                    }
                }
                $params = ['media_type' => 'CAROUSEL', 'children' => implode(',', $draft->ig_child_container_ids), 'caption' => $draft->publishCaption()];
            } else {
                $path = $files[0];
                $urlKey = $this->isVideo($path) ? 'video_url' : 'image_url';
                $params = [$urlKey => $this->publicUrl($path)];

                if ($draft->format === 'story') {
                    $params['media_type'] = 'STORIES';
                } else {
                    if ($this->isVideo($path)) {
                        $params['media_type'] = 'REELS';
                    }
                    $params['caption'] = $draft->publishCaption();
                }
            }

            $draft->forceFill(['ig_container_id' => $this->createContainer($igId, $token, $params)])->save();
        }

        // 3. Tunggu selesai diproses.
        if ($this->containerStatus($draft->ig_container_id, $token) !== 'FINISHED') {
            return self::WAIT;
        }

        // 4. Tayangkan.
        $published = $this->meta->post($igId . '/media_publish', $token, ['creation_id' => $draft->ig_container_id]);
        $mediaId = (string) ($published['id'] ?? '');
        if ($mediaId === '') {
            throw $this->problem('Instagram tidak mengembalikan ID postingan.');
        }

        $permalink = null;
        try {
            $permalink = $this->meta->get($mediaId, $token, ['fields' => 'permalink'])['permalink'] ?? null;
        } catch (ProviderException) {
            // Postingan sudah tayang; link hanya pelengkap.
        }

        $draft->forceFill([
            'publish_status' => InstagramContentDraft::PUBLISH_PUBLISHED,
            'publish_error' => null,
            'ig_media_id' => $mediaId,
            'ig_permalink' => $permalink,
            'published_at' => now(),
        ])->save();

        return self::DONE;
    }

    /** Sisa kuota posting akun ini (Instagram membatasi jumlah posting per 24 jam). */
    public function publishingLimit(string $igId, string $token): ?array
    {
        try {
            $row = $this->meta->get($igId . '/content_publishing_limit', $token, ['fields' => 'config,quota_usage'])['data'][0] ?? null;
        } catch (ProviderException) {
            return null;
        }

        if (!$row) {
            return null;
        }

        return [
            'used' => (int) ($row['quota_usage'] ?? 0),
            'total' => isset($row['config']['quota_total']) ? (int) $row['config']['quota_total'] : null,
        ];
    }

    private function createContainer(string $igId, string $token, array $params): string
    {
        $id = (string) ($this->meta->post($igId . '/media', $token, $params)['id'] ?? '');
        if ($id === '') {
            throw $this->problem('Instagram tidak mengembalikan ID container.');
        }

        return $id;
    }

    private function containerStatus(string $containerId, string $token): string
    {
        $data = $this->meta->get($containerId, $token, ['fields' => 'status_code,status']);
        $code = (string) ($data['status_code'] ?? '');

        if (in_array($code, ['ERROR', 'EXPIRED'], true)) {
            $reason = $code === 'EXPIRED'
                ? 'Media kedaluwarsa (tidak diposting dalam 24 jam). Unggah ulang lalu posting lagi.'
                : 'Instagram gagal memproses media' . (filled($data['status'] ?? null) ? ': ' . $data['status'] : '') . '. Pastikan gambar JPEG atau video MP4 sesuai ketentuan Instagram.';
            throw $this->problem($reason);
        }

        return $code;
    }

    /** Error dengan pesan yang langsung bisa dibaca tim. */
    private function problem(string $message): ProviderException
    {
        return new ProviderException(MetaClient::PROVIDER, ProviderException::INVALID_RESPONSE, $message);
    }

    private function isVideo(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::VIDEO_EXTENSIONS, true);
    }

    private function publicUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}

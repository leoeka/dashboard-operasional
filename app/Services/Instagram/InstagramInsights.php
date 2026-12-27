<?php

namespace App\Services\Instagram;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use Illuminate\Support\Facades\Cache;

/**
 * Profil akun dan performa postingan terakhir untuk brand yang sudah
 * terhubung. Disimpan di cache 15 menit supaya tidak menghabiskan kuota API
 * setiap kali halaman dibuka.
 */
class InstagramInsights
{
    public const CACHE_MINUTES = 15;

    public const MEDIA_LIMIT = 12;

    /** Metrik per postingan (feed & reels). Metrik yang tidak tersedia dilewati. */
    public const MEDIA_METRICS = ['reach', 'views', 'saved', 'shares', 'total_interactions'];

    public function __construct(private MetaClient $meta)
    {
    }

    public static function cacheKey(InstagramBrand $brand): string
    {
        return 'instagram_insights:' . $brand->id . ':' . $brand->ig_user_id;
    }

    public function forget(InstagramBrand $brand): void
    {
        Cache::forget(self::cacheKey($brand));
    }

    /**
     * @return array{profile: array, media: array<int, array>, fetched_at: string}
     */
    public function overview(InstagramBrand $brand, bool $fresh = false): array
    {
        if (!$brand->isConnected()) {
            throw new ProviderException(MetaClient::PROVIDER, ProviderException::AUTHENTICATION_FAILED, 'Akun Instagram brand ini belum dihubungkan.');
        }

        if ($fresh) {
            $this->forget($brand);
        }

        return Cache::remember(self::cacheKey($brand), now()->addMinutes(self::CACHE_MINUTES), fn () => [
            'profile' => $this->profile($brand),
            'media' => $this->media($brand),
            'fetched_at' => now()->toIso8601String(),
        ]);
    }

    private function profile(InstagramBrand $brand): array
    {
        $data = $this->meta->get($brand->ig_user_id, $brand->ig_access_token, [
            'fields' => 'username,name,biography,profile_picture_url,followers_count,follows_count,media_count',
        ]);

        return [
            'username' => $data['username'] ?? $brand->ig_connected_username,
            'name' => $data['name'] ?? null,
            'biography' => $data['biography'] ?? null,
            'picture' => $data['profile_picture_url'] ?? null,
            'followers' => isset($data['followers_count']) ? (int) $data['followers_count'] : null,
            'follows' => isset($data['follows_count']) ? (int) $data['follows_count'] : null,
            'media_count' => isset($data['media_count']) ? (int) $data['media_count'] : null,
        ];
    }

    private function media(InstagramBrand $brand): array
    {
        $data = $this->meta->get($brand->ig_user_id . '/media', $brand->ig_access_token, [
            'fields' => 'id,caption,media_type,media_product_type,media_url,thumbnail_url,permalink,timestamp,like_count,comments_count',
            'limit' => self::MEDIA_LIMIT,
        ]);

        return collect($data['data'] ?? [])->map(function (array $item) use ($brand) {
            return [
                'id' => (string) ($item['id'] ?? ''),
                'caption' => (string) ($item['caption'] ?? ''),
                'type' => $item['media_product_type'] ?? $item['media_type'] ?? null,
                'image' => $item['thumbnail_url'] ?? (($item['media_type'] ?? '') === 'VIDEO' ? null : ($item['media_url'] ?? null)),
                'permalink' => $item['permalink'] ?? null,
                'timestamp' => $item['timestamp'] ?? null,
                'likes' => isset($item['like_count']) ? (int) $item['like_count'] : null,
                'comments' => isset($item['comments_count']) ? (int) $item['comments_count'] : null,
                'metrics' => $this->mediaMetrics($brand, (string) ($item['id'] ?? '')),
            ];
        })->filter(fn ($item) => $item['id'] !== '')->values()->all();
    }

    /**
     * Insight satu postingan. Kalau Meta menolak salah satu metrik (misalnya
     * jenis postingan tidak mendukungnya), postingan tetap tampil tanpa angka itu.
     */
    private function mediaMetrics(InstagramBrand $brand, string $mediaId): array
    {
        if ($mediaId === '') {
            return [];
        }

        try {
            $data = $this->meta->get($mediaId . '/insights', $brand->ig_access_token, [
                'metric' => implode(',', self::MEDIA_METRICS),
            ]);
        } catch (ProviderException $e) {
            if ($e->errorCode === ProviderException::AUTHENTICATION_FAILED && $e->providerStatus === '190') {
                throw $e;
            }

            return [];
        }

        return collect($data['data'] ?? [])
            ->mapWithKeys(fn ($row) => [($row['name'] ?? '') => $row['values'][0]['value'] ?? ($row['total_value']['value'] ?? null)])
            ->filter(fn ($value, $name) => $name !== '' && is_numeric($value))
            ->map(fn ($value) => (int) $value)
            ->all();
    }
}

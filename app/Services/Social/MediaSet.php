<?php

namespace App\Services\Social;

use App\Models\InstagramContentDraft;
use Illuminate\Support\Facades\Storage;

/**
 * File gambar/video sebuah draf, dalam bentuk yang dibutuhkan platform lain.
 */
class MediaSet
{
    private const VIDEO_EXTENSIONS = ['mp4', 'mov'];

    /** @var list<array{path:string, url:string, video:bool}> */
    public array $files = [];

    public function __construct(public InstagramContentDraft $draft)
    {
        foreach ($draft->media_paths ?? [] as $path) {
            $this->files[] = [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'video' => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::VIDEO_EXTENSIONS, true),
            ];
        }
    }

    /** none | image | images | video | mixed */
    public function kind(): string
    {
        $videos = collect($this->files)->where('video', true)->count();
        $count = count($this->files);

        return match (true) {
            $count === 0 => 'none',
            $videos === 0 => $count === 1 ? 'image' : 'images',
            $count === 1 => 'video',
            default => 'mixed',
        };
    }

    /** @return list<string> */
    public function urls(): array
    {
        return array_column($this->files, 'url');
    }

    public function first(): ?array
    {
        return $this->files[0] ?? null;
    }

    public function absolutePath(array $file): string
    {
        return Storage::disk('public')->path($file['path']);
    }
}

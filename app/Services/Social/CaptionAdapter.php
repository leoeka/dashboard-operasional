<?php

namespace App\Services\Social;

use App\Models\InstagramContentDraft;

/**
 * Menyesuaikan caption Instagram dengan batas tiap platform.
 */
class CaptionAdapter
{
    public function facebook(InstagramContentDraft $draft): string
    {
        return $draft->publishCaption();
    }

    /** Threads: maks 500 karakter; hashtag panjang tidak lazim di Threads jadi tidak disertakan. */
    public function threads(InstagramContentDraft $draft): string
    {
        return $this->cut(trim((string) $draft->caption), 500);
    }

    /** TikTok video: judul/caption maks 2.200 karakter. */
    public function tiktokVideo(InstagramContentDraft $draft): string
    {
        return $this->cut($draft->publishCaption(), 2200);
    }

    /** @return array{title:string, description:string} TikTok foto: judul maks 90, deskripsi maks 4.000. */
    public function tiktokPhoto(InstagramContentDraft $draft): array
    {
        return [
            'title' => $this->cut($this->headline($draft), 90),
            'description' => $this->cut($draft->publishCaption(), 4000),
        ];
    }

    /** @return array{title:string, description:string, tags:list<string>} YouTube Shorts. */
    public function youtube(InstagramContentDraft $draft): array
    {
        // YouTube menolak tanda < dan > di judul/deskripsi.
        $clean = fn (string $text) => str_replace(['<', '>'], '', $text);
        $description = $clean($draft->publishCaption());
        if (!preg_match('/#shorts\b/i', $description)) {
            $description = trim($description . "\n\n#Shorts");
        }
        $tags = collect(preg_split('/\s+/', (string) $draft->hashtags))
            ->map(fn ($t) => ltrim(trim($t), '#'))
            ->filter(fn ($t) => $t !== '' && mb_strlen($t) <= 30)
            ->unique()
            ->take(15)
            ->values()
            ->all();

        return [
            'title' => $this->cut($clean($this->headline($draft)), 100),
            'description' => $this->cut($description, 5000),
            'tags' => $tags,
        ];
    }

    /** Hook, atau kalimat pertama caption, atau topik. */
    public function headline(InstagramContentDraft $draft): string
    {
        foreach ([$draft->hook, strtok((string) $draft->caption, "\n"), $draft->topic] as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return 'Konten baru';
    }

    public function cut(string $text, int $max): string
    {
        $text = trim($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $slice = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($slice, ' ');
        if ($space !== false && $space > $max * 0.6) {
            $slice = mb_substr($slice, 0, $space);
        }

        return rtrim($slice, " ,.;:-\n") . '…';
    }
}

<?php

namespace App\Services\Article;

use App\Exceptions\ProviderException;
use App\Models\SeoContentBrief;
use App\Services\Instagram\ClaudeClient;

/**
 * Content brief & outline (ART-08) dan saran metadata (ART-07) dengan Claude.
 * Semua hasil adalah draf: penulis wajib meninjau dan mengedit.
 */
class ContentBriefGenerator
{
    private const SYSTEM = 'Kamu content strategist SEO senior untuk agensi digital di Bali. Kamu menulis dalam Bahasa Indonesia yang natural. '
        . 'Kamu menyusun struktur artikel berdasarkan search intent, bukan menjejalkan keyword. Heading dibuat untuk membantu pembaca, '
        . 'dan keyword hanya dipakai bila terdengar natural. Kamu tidak mengarang data, angka, atau statistik.';

    public function __construct(private ClaudeClient $claude)
    {
    }

    /**
     * @param  list<string>  $secondary
     *
     * @throws ProviderException
     */
    public function generate(string $mainKeyword, array $secondary, string $audience, string $intent, string $notes = '', string $website = ''): array
    {
        $intentLabel = SeoContentBrief::INTENTS[$intent] ?? $intent;
        $secondaryText = $secondary === [] ? '(tidak ada, sarankan bila relevan)' : implode(', ', $secondary);
        $titleRange = config('article_seo.meta_title');
        $descRange = config('article_seo.meta_description');

        $prompt = <<<PROMPT
        Buat content brief dan outline artikel.

        Keyword utama: {$mainKeyword}
        Keyword turunan dari tim: {$secondaryText}
        Target pembaca: {$audience}
        Search intent: {$intentLabel}
        Website: {$website}
        Catatan tambahan: {$notes}

        Aturan:
        - Tepat satu H1. H2 untuk bagian utama, H3 untuk sub-bagian. Jangan melompat dari H2 ke H4.
        - Heading harus bermakna bagi pembaca; jangan membuat heading hanya untuk memasukkan keyword.
        - Tiap heading berisi 2-4 poin bahasan singkat (apa yang perlu dijelaskan di bagian itu).
        - Sarankan keyword turunan tambahan yang relevan (berbeda dari yang sudah diberikan tim).
        - Meta title {$titleRange['min']}-{$titleRange['max']} karakter, meta description {$descRange['min']}-{$descRange['max']} karakter, slug huruf kecil dengan tanda hubung.
        - Jangan mengarang angka, harga, atau statistik; tulis "[data perlu dicek]" bila butuh data.

        Jawab HANYA JSON:
        {
          "title_options": ["3 opsi judul H1"],
          "intent_summary": "1-2 kalimat: apa yang dicari pembaca dengan keyword ini",
          "angle": "sudut pandang/pembeda artikel",
          "word_count_target": 1200,
          "outline": [{"level":"h1|h2|h3","text":"teks heading","points":["poin bahasan"]}],
          "must_cover": ["hal yang wajib dibahas"],
          "faq": ["pertanyaan yang sering ditanyakan"],
          "suggested_secondary_keywords": ["keyword turunan tambahan"],
          "meta_title": "...",
          "meta_description": "...",
          "slug": "...",
          "notes_for_writer": "catatan singkat untuk penulis"
        }
        PROMPT;

        $data = $this->claude->json(self::SYSTEM, $prompt, 6000);

        if (!is_array($data['outline'] ?? null) || $data['outline'] === []) {
            throw ProviderException::invalidResponse('anthropic', 'Outline kosong.');
        }

        $strings = fn ($list, int $max) => collect(is_array($list) ? $list : [])->map(fn ($v) => trim((string) $v))->filter()->take($max)->values()->all();

        return [
            'title_options' => $strings($data['title_options'] ?? [], 5),
            'intent_summary' => trim((string) ($data['intent_summary'] ?? '')),
            'angle' => trim((string) ($data['angle'] ?? '')),
            'word_count_target' => max(0, (int) ($data['word_count_target'] ?? 0)),
            'outline' => collect($data['outline'])->filter(fn ($r) => is_array($r) && trim((string) ($r['text'] ?? '')) !== '')->map(fn ($r) => [
                'level' => in_array($r['level'] ?? '', ['h1', 'h2', 'h3'], true) ? $r['level'] : 'h2',
                'text' => trim((string) $r['text']),
                'points' => $strings($r['points'] ?? [], 8),
            ])->values()->all(),
            'must_cover' => $strings($data['must_cover'] ?? [], 12),
            'faq' => $strings($data['faq'] ?? [], 8),
            'suggested_secondary_keywords' => $strings($data['suggested_secondary_keywords'] ?? [], 12),
            'meta_title' => trim((string) ($data['meta_title'] ?? '')),
            'meta_description' => trim((string) ($data['meta_description'] ?? '')),
            'slug' => TextTools::slugify((string) ($data['slug'] ?? $mainKeyword)),
            'notes_for_writer' => trim((string) ($data['notes_for_writer'] ?? '')),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Tiga opsi meta title + description + slug untuk artikel yang sudah ditulis.
     *
     * @return list<array{meta_title:string, meta_description:string, slug:string}>
     *
     * @throws ProviderException
     */
    public function suggestMeta(string $title, string $mainKeyword, string $excerpt): array
    {
        $titleRange = config('article_seo.meta_title');
        $descRange = config('article_seo.meta_description');

        $prompt = <<<PROMPT
        Judul artikel: {$title}
        Keyword utama: {$mainKeyword}
        Cuplikan isi:
        {$excerpt}

        Buat 3 opsi metadata. Meta title {$titleRange['min']}-{$titleRange['max']} karakter, meta description {$descRange['min']}-{$descRange['max']} karakter,
        keyword dipakai secara natural (tidak dipaksa), sesuai isi artikel, tanpa klaim berlebihan. Slug huruf kecil dengan tanda hubung.
        Jawab HANYA JSON tanpa penjelasan dan tanpa blok kode: {"options":[{"meta_title":"...","meta_description":"...","slug":"..."}]}
        PROMPT;

        $data = $this->claude->json(self::SYSTEM, $prompt, 4000);

        return collect($data['options'] ?? [])
            ->filter(fn ($o) => is_array($o) && trim((string) ($o['meta_title'] ?? '')) !== '')
            ->map(fn ($o) => [
                'meta_title' => trim((string) $o['meta_title']),
                'meta_description' => trim((string) ($o['meta_description'] ?? '')),
                'slug' => TextTools::slugify((string) ($o['slug'] ?? $o['meta_title'])),
            ])
            ->take(3)
            ->values()
            ->all();
    }
}

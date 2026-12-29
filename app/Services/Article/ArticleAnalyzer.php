<?php

namespace App\Services\Article;

use App\Models\SeoArticle;

/**
 * Pemeriksaan artikel sebelum publish (ART-02 s/d ART-07, digabung jadi checklist ART-05).
 *
 * Setiap pemeriksaan berstatus:
 *  - pass   : sesuai panduan
 *  - review : perlu dilihat editor (bukan "gagal"; editor yang memutuskan)
 *  - info   : informasi saja, tidak memengaruhi skor
 *
 * Skor = persentase pemeriksaan "pass" dari semua yang pass/review. Skor tinggi
 * tidak berarti artikel pasti ranking; itu hanya tanda checklist sudah terpenuhi.
 */
class ArticleAnalyzer
{
    public function __construct(private HtmlSanitizer $sanitizer)
    {
    }

    public function analyze(SeoArticle $article): array
    {
        $html = $this->sanitizer->clean($article->content_html);
        $doc = ArticleDocument::fromHtml($html);
        $profile = $article->profile();

        $checks = [];
        $add = function (string $group, string $key, string $label, string $status, string $message) use (&$checks) {
            $checks[] = compact('group', 'key', 'label', 'status', 'message');
        };

        $headings = $this->headings($article, $doc, $profile, $add);
        $keyword = $this->mainKeyword($article, $doc, $profile, $add);
        $secondary = $this->secondary($article, $doc, $add);
        $meta = $this->metadata($article, $add);
        $content = $this->content($doc, $profile, $add);
        $links = $this->links($article, $doc, $profile, $add);
        $similarity = $this->similarity($article, $doc, $add);

        $pass = collect($checks)->where('status', 'pass')->count();
        $review = collect($checks)->where('status', 'review')->count();
        $score = ($pass + $review) > 0 ? (int) round($pass / ($pass + $review) * 100) : 0;

        return [
            'version' => 1,
            'profile' => $article->profileKey(),
            'profile_label' => $profile['label'],
            'score' => $score,
            'summary' => [
                'pass' => $pass,
                'review' => $review,
                'info' => collect($checks)->where('status', 'info')->count(),
                'ready' => $review === 0,
                'verdict' => $review === 0
                    ? 'Checklist terpenuhi. Artikel siap dipublikasikan setelah dibaca editor.'
                    : "Ada {$review} poin yang perlu ditinjau sebelum publish.",
            ],
            'stats' => [
                'words' => $doc->wordCount(),
                'reading_minutes' => max(1, (int) ceil($doc->wordCount() / 200)),
                'paragraphs' => count($doc->paragraphs),
                'images' => count($doc->images),
                'h1' => $headings['counts']['h1'],
                'h2' => $headings['counts']['h2'],
                'h3' => $headings['counts']['h3'],
                'internal_links' => count($links['internal']),
                'external_links' => count($links['external']),
            ],
            'content_hash' => self::contentHash($doc),
            'headings' => $headings,
            'keyword' => $keyword,
            'secondary' => $secondary,
            'meta' => $meta,
            'content' => $content,
            'links' => $links,
            'similarity' => $similarity,
            'checks' => $checks,
        ];
    }

    public static function contentHash(ArticleDocument $doc): string
    {
        return sha1(TextTools::normalize($doc->text));
    }

    /* ---------------------------------------------------------------- ART-02 */

    private function headings(SeoArticle $article, ArticleDocument $doc, array $profile, callable $add): array
    {
        $items = [];
        $jumps = [];
        $empty = 0;
        $h1FromTitle = false;

        $headings = $doc->headings;
        $h1Count = collect($headings)->where('level', 1)->count();

        // CMS seperti WordPress menampilkan judul artikel sebagai H1 di luar isi konten.
        if ($h1Count === 0 && trim((string) $article->title) !== '') {
            array_unshift($headings, ['level' => 1, 'text' => trim((string) $article->title)]);
            $h1FromTitle = true;
            $h1Count = 1;
        }

        $previous = null;
        foreach ($headings as $i => $heading) {
            $issue = null;
            if ($heading['text'] === '') {
                $issue = 'Heading kosong';
                $empty++;
            } elseif ($previous !== null && $heading['level'] > $previous + 1) {
                $issue = "Melompat dari H{$previous} ke H{$heading['level']}";
                $jumps[] = $issue . ': "' . mb_strimwidth($heading['text'], 0, 60, '…') . '"';
            } elseif ($previous === null && $heading['level'] > 2) {
                $issue = "Heading pertama langsung H{$heading['level']}";
                $jumps[] = $issue;
            }
            $items[] = $heading + ['issue' => $issue, 'from_title' => $h1FromTitle && $i === 0];
            $previous = $heading['level'];
        }

        $counts = [
            'h1' => $h1Count,
            'h2' => collect($headings)->where('level', 2)->count(),
            'h3' => collect($headings)->where('level', 3)->count(),
        ];

        if ($profile['single_h1']) {
            match (true) {
                $h1Count === 0 => $add('Struktur heading', 'h1', 'Jumlah H1', 'review', 'Belum ada H1 dan judul artikel kosong. Isi judul artikel atau tambahkan satu H1.'),
                $h1Count > 1 => $add('Struktur heading', 'h1', 'Jumlah H1', 'review', "Ada {$h1Count} H1. Standar editorial: satu H1 per artikel; ubah sisanya menjadi H2."),
                default => $add('Struktur heading', 'h1', 'Jumlah H1', 'pass', $h1FromTitle
                    ? 'Satu H1, diambil dari judul artikel (CMS seperti WordPress menampilkan judul sebagai H1).'
                    : 'Satu H1 di dalam konten.'),
            };
        }

        if ($doc->wordCount() >= 300 && $counts['h2'] === 0) {
            $add('Struktur heading', 'h2', 'Subjudul H2', 'review', 'Belum ada H2. Artikel panjang lebih mudah dipindai pembaca dan mesin pencari bila dibagi dengan subjudul.');
        } elseif ($counts['h2'] > 0) {
            $add('Struktur heading', 'h2', 'Subjudul H2', 'pass', "{$counts['h2']} subjudul H2, {$counts['h3']} H3.");
        }

        if ($jumps !== []) {
            $add('Struktur heading', 'heading_order', 'Urutan heading', 'review', 'Urutan heading melompat: ' . implode('; ', array_slice($jumps, 0, 4)) . (count($jumps) > 4 ? '; …' : '') . '.');
        } elseif (count($headings) > 1) {
            $add('Struktur heading', 'heading_order', 'Urutan heading', 'pass', 'Urutan heading berjenjang rapi (tidak ada yang melompat).');
        }

        if ($empty > 0) {
            $add('Struktur heading', 'heading_empty', 'Heading kosong', 'review', "{$empty} heading tidak berisi teks.");
        }

        return ['counts' => $counts, 'items' => $items, 'h1_from_title' => $h1FromTitle];
    }

    /* ---------------------------------------------------------------- ART-03 */

    private function mainKeyword(SeoArticle $article, ArticleDocument $doc, array $profile, callable $add): array
    {
        $keyword = trim((string) $article->main_keyword);
        if ($keyword === '') {
            $add('Keyword utama', 'kw_set', 'Keyword utama', 'review', 'Keyword utama belum diisi, jadi penempatan dan frekuensinya tidak bisa diperiksa.');

            return ['keyword' => null, 'count' => 0, 'variations' => 0, 'density' => 0, 'places' => []];
        }

        $words = max(1, $doc->wordCount());
        $count = TextTools::countPhrase($doc->text, $keyword);
        $variations = TextTools::countVariations($doc->text, $keyword);
        $density = round($count * count(TextTools::words($keyword)) / $words * 100, 2);

        $h1 = implode(' | ', $doc->headingTexts(1)) ?: (string) $article->title;
        $subheadings = array_merge($doc->headingTexts(2), $doc->headingTexts(3));
        $headingHits = collect($subheadings)->filter(fn ($h) => TextTools::containsPhrase($h, $keyword))->count();
        $headingVariants = collect($subheadings)->filter(fn ($h) => !TextTools::containsPhrase($h, $keyword) && TextTools::containsAllWords($h, $keyword))->count();

        $place = function (string $label, string $text, bool $slug = false) use ($keyword): array {
            $text = $slug ? str_replace(['-', '_', '/'], ' ', $text) : $text;
            $state = trim($text) === '' ? 'empty'
                : (TextTools::containsPhrase($text, $keyword) ? 'exact'
                : (TextTools::containsAllWords($text, $keyword) ? 'variant' : 'missing'));

            return ['place' => $label, 'state' => $state];
        };

        $places = [
            $place('Judul (H1)', $h1),
            $place('Meta title', (string) $article->meta_title),
            $place('Paragraf pembuka', $doc->intro()),
            ['place' => 'Subjudul H2/H3', 'state' => $headingHits > 0 ? 'exact' : ($headingVariants > 0 ? 'variant' : ($subheadings === [] ? 'empty' : 'missing')),
                'detail' => count($subheadings) > 0 ? "{$headingHits} dari " . count($subheadings) . ' subjudul memuat frasa utuh' . ($headingVariants ? ", {$headingVariants} memuat variasinya" : '') : null],
            $place('Slug / URL', (string) $article->slug, true),
            $place('Meta description', (string) $article->meta_description),
            ['place' => 'Isi artikel', 'state' => $count > 0 ? 'exact' : ($variations > 0 ? 'variant' : 'missing'), 'detail' => "{$count}× frasa utuh, {$variations} kalimat memakai variasinya"],
        ];

        $found = fn (string $label) => in_array(collect($places)->firstWhere('place', $label)['state'] ?? 'missing', ['exact', 'variant'], true);

        $add('Keyword utama', 'kw_title', 'Keyword di judul / meta title', $found('Judul (H1)') || $found('Meta title') ? 'pass' : 'review',
            $found('Judul (H1)') || $found('Meta title') ? 'Keyword (atau variasinya) muncul di judul atau meta title.' : 'Keyword belum muncul di judul maupun meta title.');

        $add('Keyword utama', 'kw_intro', 'Keyword di paragraf pembuka', $found('Paragraf pembuka') ? 'pass' : 'review',
            $found('Paragraf pembuka') ? 'Keyword muncul di paragraf pembuka, jadi topik langsung jelas.' : 'Keyword belum muncul di paragraf pembuka. Sebutkan topiknya sejak awal secara natural.');

        if ($count === 0 && $variations === 0) {
            $add('Keyword utama', 'kw_body', 'Frekuensi keyword', 'review', 'Keyword utama tidak ditemukan di isi artikel.');
        } elseif ($density > (float) $profile['max_density']) {
            $add('Keyword utama', 'kw_body', 'Frekuensi keyword', 'review',
                "Keyword muncul {$count}× (perkiraan kepadatan {$density}%). Terlihat berlebihan untuk panjang artikel ini; ganti sebagian dengan sinonim atau kalimat yang lebih natural.");
        } else {
            $add('Keyword utama', 'kw_body', 'Frekuensi keyword', 'pass',
                "Keyword muncul {$count}× (perkiraan kepadatan {$density}%)" . ($variations ? " dan {$variations} kalimat memakai variasinya" : '') . '. Wajar.');
        }

        $add('Keyword utama', 'kw_slug', 'Keyword di slug', $found('Slug / URL') ? 'pass' : 'review',
            $found('Slug / URL') ? 'Slug memuat keyword.' : 'Slug belum memuat kata-kata keyword utama.');

        $add('Keyword utama', 'kw_meta_description', 'Keyword di meta description', $found('Meta description') ? 'pass' : 'review',
            $found('Meta description') ? 'Meta description memuat keyword.' : 'Meta description belum memuat keyword (Google menebalkan kata yang dicari).');

        $add('Keyword utama', 'kw_headings', 'Keyword di subjudul', 'info',
            'Tidak wajib di semua subjudul. ' . ($headingHits + $headingVariants > 0 ? 'Sudah dipakai di sebagian subjudul.' : 'Pertimbangkan memakai keyword atau variasinya di satu subjudul bila relevan.'));

        return compact('keyword', 'count', 'variations', 'density', 'places');
    }

    /* ---------------------------------------------------------------- ART-04 */

    private function secondary(SeoArticle $article, ArticleDocument $doc, callable $add): array
    {
        $rows = [];
        $h1 = implode(' ', $doc->headingTexts(1)) . ' ' . $article->title . ' ' . $article->meta_title;
        $subheadings = implode(' . ', array_merge($doc->headingTexts(2), $doc->headingTexts(3), $doc->headingTexts(4)));
        $paragraphs = implode(' ', $doc->paragraphs) ?: $doc->text;

        foreach ($article->secondaryList() as $item) {
            $kw = $item['keyword'];
            $count = TextTools::countPhrase($doc->text, $kw);
            $variations = TextTools::countVariations($doc->text, $kw);
            $locations = [];
            if (TextTools::containsPhrase($h1, $kw)) {
                $locations[] = 'Judul';
            }
            if (TextTools::containsPhrase($subheadings, $kw)) {
                $locations[] = 'Subjudul';
            }
            if (TextTools::containsPhrase($paragraphs, $kw)) {
                $locations[] = 'Paragraf';
            }

            $rows[] = [
                'keyword' => $kw,
                'source' => $item['source'],
                'count' => $count,
                'variations' => $variations,
                'locations' => $locations,
                'status' => $count > 0 ? 'found' : ($variations > 0 ? 'variant' : 'missing'),
            ];
        }

        $total = count($rows);
        $covered = collect($rows)->whereIn('status', ['found', 'variant'])->count();
        $missing = collect($rows)->where('status', 'missing')->pluck('keyword')->all();

        if ($total === 0) {
            $add('Keyword turunan', 'secondary', 'Cakupan keyword turunan', 'info', 'Belum ada keyword turunan yang dimasukkan.');
        } elseif ($missing === []) {
            $add('Keyword turunan', 'secondary', 'Cakupan keyword turunan', 'pass', "Semua {$total} keyword turunan tercakup.");
        } else {
            $add('Keyword turunan', 'secondary', 'Cakupan keyword turunan', 'review',
                "{$covered} dari {$total} tercakup. Belum ada: " . implode(', ', array_slice($missing, 0, 6)) . (count($missing) > 6 ? ', …' : '') . '.');
        }

        return compact('rows', 'total', 'covered');
    }

    /* ---------------------------------------------------------------- ART-07 */

    private function metadata(SeoArticle $article, callable $add): array
    {
        $titleRange = config('article_seo.meta_title');
        $descRange = config('article_seo.meta_description');
        $slugMax = (int) config('article_seo.slug_max', 75);

        $title = trim((string) $article->meta_title);
        $desc = trim((string) $article->meta_description);
        $slug = trim((string) $article->slug, " /");

        $titleLength = mb_strlen($title);
        $descLength = mb_strlen($desc);

        if ($title === '') {
            $add('Metadata', 'meta_title', 'Meta title', 'review', 'Meta title kosong. Google akan menebak judul sendiri dari halaman.');
        } elseif ($titleLength < $titleRange['min'] || $titleLength > $titleRange['max']) {
            $add('Metadata', 'meta_title', 'Meta title', 'review',
                "Panjang {$titleLength} karakter. Panduan: {$titleRange['min']}–{$titleRange['max']} karakter agar tampil utuh (panduan tampilan, bukan jaminan Google menampilkannya persis).");
        } else {
            $add('Metadata', 'meta_title', 'Meta title', 'pass', "Panjang {$titleLength} karakter, sesuai panduan.");
        }

        if ($desc === '') {
            $add('Metadata', 'meta_description', 'Meta description', 'review', 'Meta description kosong. Google akan memotong kalimat dari isi artikel.');
        } elseif ($descLength < $descRange['min'] || $descLength > $descRange['max']) {
            $add('Metadata', 'meta_description', 'Meta description', 'review',
                "Panjang {$descLength} karakter. Panduan: {$descRange['min']}–{$descRange['max']} karakter (panduan tampilan, bukan jaminan).");
        } else {
            $add('Metadata', 'meta_description', 'Meta description', 'pass', "Panjang {$descLength} karakter, sesuai panduan.");
        }

        $slugIssues = [];
        if ($slug === '') {
            $slugIssues[] = 'slug kosong';
        } else {
            $lastSegment = basename($slug);
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $lastSegment)) {
                $slugIssues[] = 'sebaiknya huruf kecil, angka, dan tanda hubung saja (contoh: ' . TextTools::slugify($lastSegment) . ')';
            }
            if (mb_strlen($lastSegment) > $slugMax) {
                $slugIssues[] = "terlalu panjang (" . mb_strlen($lastSegment) . " karakter, panduan maks. {$slugMax})";
            }
        }
        $add('Metadata', 'slug', 'Slug', $slugIssues === [] ? 'pass' : 'review',
            $slugIssues === [] ? 'Slug rapi dan mudah dibaca.' : 'Slug: ' . implode('; ', $slugIssues) . '.');

        $duplicates = $this->duplicateMetadata($article, $title, $desc, $slug);
        if ($duplicates !== []) {
            $add('Metadata', 'meta_duplicate', 'Duplikasi metadata', 'review',
                'Sama dengan artikel lain di website ini: ' . implode('; ', array_map(fn ($d) => "{$d['field']} = \"{$d['title']}\"", $duplicates)) . '.');
        } elseif ($article->host()) {
            $add('Metadata', 'meta_duplicate', 'Duplikasi metadata', 'pass', 'Meta title, meta description, dan slug tidak sama dengan artikel lain di website ini.');
        } else {
            $add('Metadata', 'meta_duplicate', 'Duplikasi metadata', 'info', 'Isi kolom website agar duplikasi dengan artikel lain di website yang sama bisa dicek.');
        }

        return [
            'title' => $title, 'title_length' => $titleLength, 'title_range' => $titleRange,
            'description' => $desc, 'description_length' => $descLength, 'description_range' => $descRange,
            'slug' => $slug, 'duplicates' => $duplicates,
        ];
    }

    /** @return list<array{field:string, id:int, title:string}> */
    private function duplicateMetadata(SeoArticle $article, string $title, string $desc, string $slug): array
    {
        $host = $article->host();
        if (!$host) {
            return [];
        }

        $others = SeoArticle::query()
            ->when($article->exists, fn ($q) => $q->whereKeyNot($article->getKey()))
            ->whereNotNull('website')
            ->get(['id', 'title', 'website', 'source_url', 'meta_title', 'meta_description', 'slug'])
            ->filter(fn (SeoArticle $other) => $other->host() === $host);

        $same = fn (?string $a, string $b) => $b !== '' && mb_strtolower(trim((string) $a)) === mb_strtolower($b);
        $found = [];
        foreach ($others as $other) {
            if ($same($other->meta_title, $title)) {
                $found[] = ['field' => 'Meta title', 'id' => $other->id, 'title' => $other->title];
            }
            if ($same($other->meta_description, $desc)) {
                $found[] = ['field' => 'Meta description', 'id' => $other->id, 'title' => $other->title];
            }
            if ($same(trim((string) $other->slug, ' /'), $slug)) {
                $found[] = ['field' => 'Slug', 'id' => $other->id, 'title' => $other->title];
            }
        }

        return $found;
    }

    /* ---------------------------------------------------------------- konten */

    private function content(ArticleDocument $doc, array $profile, callable $add): array
    {
        $words = $doc->wordCount();
        $min = (int) $profile['min_words'];
        $add('Konten', 'length', 'Panjang konten', $words >= $min ? 'pass' : 'review',
            $words >= $min ? "{$words} kata (panduan minimal {$min} untuk {$profile['label']})." : "{$words} kata. Panduan untuk {$profile['label']}: minimal {$min} kata, bila topiknya memang butuh pembahasan lebih dalam.");

        $missingAlt = collect($doc->images)->filter(fn ($img) => $img['alt'] === null || $img['alt'] === '')->count();
        if ($doc->images === []) {
            $add('Konten', 'images', 'Gambar & alt text', $profile['require_image'] ? 'review' : 'info', 'Belum ada gambar di konten.');
        } elseif ($missingAlt > 0) {
            $add('Konten', 'images', 'Gambar & alt text', 'review', "{$missingAlt} dari " . count($doc->images) . ' gambar belum punya alt text (deskripsi gambar untuk pembaca layar dan Google Images).');
        } else {
            $add('Konten', 'images', 'Gambar & alt text', 'pass', count($doc->images) . ' gambar, semuanya punya alt text.');
        }

        $faqHeading = collect($doc->headings)->contains(fn ($h) => preg_match('/\b(faq|pertanyaan|tanya jawab)\b/iu', $h['text']));
        $questionHeadings = collect($doc->headings)->filter(fn ($h) => $h['level'] >= 2 && str_ends_with($h['text'], '?'))->count();
        $hasFaq = $faqHeading || $questionHeadings >= 3;
        if ($profile['require_faq']) {
            $add('Konten', 'faq', 'Bagian FAQ', $hasFaq ? 'pass' : 'review', $hasFaq ? 'Bagian FAQ terdeteksi.' : 'Belum ada bagian FAQ. Untuk jenis artikel ini, FAQ membantu menjawab pertanyaan lanjutan pembaca.');
        } else {
            $add('Konten', 'faq', 'Bagian FAQ', 'info', $hasFaq ? 'Bagian FAQ terdeteksi.' : 'Tidak ada bagian FAQ (opsional untuk jenis artikel ini).');
        }

        return ['words' => $words, 'min_words' => $min, 'images' => $doc->images, 'missing_alt' => $missingAlt, 'has_faq' => $hasFaq];
    }

    /* ---------------------------------------------------------------- ART-06 */

    private function links(SeoArticle $article, ArticleDocument $doc, array $profile, callable $add): array
    {
        $host = $article->host();
        $status = $article->link_status ?? [];
        $groups = ['internal' => [], 'external' => [], 'other' => []];
        $genericAnchors = ['klik di sini', 'di sini', 'disini', 'klik disini', 'click here', 'here', 'baca selengkapnya', 'selengkapnya', 'link', 'read more'];

        foreach ($doc->links as $link) {
            $resolved = LinkClassifier::resolve($link['href'], $host);
            $type = LinkClassifier::type($link['href'], $resolved, $host);
            $anchor = $link['text'];

            $issue = match (true) {
                $anchor === '' => 'Anchor text kosong (mungkin link gambar)',
                in_array(mb_strtolower($anchor), $genericAnchors, true) => 'Anchor text umum; lebih baik menjelaskan tujuan link',
                default => null,
            };

            $row = [
                'href' => $link['href'],
                'url' => $resolved,
                'text' => $anchor,
                'nofollow' => str_contains($link['rel'], 'nofollow'),
                'issue' => $issue,
                'status' => $resolved ? ($status[$resolved] ?? null) : null,
            ];

            $groups[$type][] = $row;
        }

        $internal = count($groups['internal']);
        $external = count($groups['external']);

        if ($internal === 0) {
            $add('Link', 'internal_links', 'Link internal', $profile['require_internal_link'] ? 'review' : 'info',
                $host ? 'Belum ada link ke halaman lain di website sendiri. Tambahkan link ke artikel atau layanan yang relevan.' : 'Belum ada link internal terdeteksi. Isi kolom website agar link internal bisa dikenali.');
        } else {
            $add('Link', 'internal_links', 'Link internal', 'pass', "{$internal} link internal.");
        }

        if ($external === 0) {
            $add('Link', 'external_links', 'Link eksternal', $profile['require_external_link'] ? 'review' : 'info',
                'Belum ada link ke sumber luar.' . ($profile['require_external_link'] ? ' Untuk jenis artikel ini, rujukan ke sumber tepercaya menambah kredibilitas.' : ''));
        } else {
            $add('Link', 'external_links', 'Link eksternal', 'pass', "{$external} link eksternal.");
        }

        $checkable = collect($groups['internal'])->merge($groups['external'])->filter(fn ($r) => $r['url']);
        if ($checkable->isNotEmpty()) {
            $broken = $checkable->filter(fn ($r) => in_array($r['status']['state'] ?? null, ['broken', 'error'], true));
            $unchecked = $checkable->filter(fn ($r) => $r['status'] === null)->count();
            if ($broken->isNotEmpty()) {
                $add('Link', 'broken_links', 'Link rusak', 'review', $broken->count() . ' link bermasalah: ' . $broken->take(3)->map(fn ($r) => $r['url'] . ' (' . ($r['status']['label'] ?? '') . ')')->implode(', ') . '.');
            } elseif ($unchecked > 0) {
                $add('Link', 'broken_links', 'Link rusak', 'info', "Status {$unchecked} link belum dicek. Klik \"Cek status link\".");
            } else {
                $add('Link', 'broken_links', 'Link rusak', 'pass', 'Semua link yang bisa dicek merespons normal.');
            }
        }

        $emptyAnchors = $checkable->filter(fn ($r) => $r['issue'] !== null)->count();
        if ($emptyAnchors > 0) {
            $add('Link', 'anchors', 'Anchor text', 'info', "{$emptyAnchors} link memakai anchor kosong atau umum (\"klik di sini\"). Anchor yang menjelaskan tujuan lebih membantu pembaca.");
        }

        return $groups;
    }

    /* ---------------------------------------------------------------- ART-01 status */

    private function similarity(SeoArticle $article, ArticleDocument $doc, callable $add): array
    {
        $result = $article->similarity_result ?? [];
        $threshold = (int) config('article_seo.similarity.review_above', 15);
        $state = $article->similarity_status;

        if ($article->isCheckingSimilarity()) {
            $add('Orisinalitas', 'similarity', 'Cek kemiripan konten', 'info', 'Sedang diperiksa.');

            return ['state' => 'running'];
        }

        if ($state === SeoArticle::SIMILARITY_FAILED) {
            $add('Orisinalitas', 'similarity', 'Cek kemiripan konten', 'review', 'Cek terakhir gagal: ' . ($result['error'] ?? 'tidak diketahui') . ' Coba cek ulang.');

            return ['state' => 'failed'];
        }

        if ($state !== SeoArticle::SIMILARITY_DONE) {
            $add('Orisinalitas', 'similarity', 'Cek kemiripan konten', 'review', 'Belum dicek kemiripannya dengan konten lain di internet.');

            return ['state' => 'none'];
        }

        if (($result['content_hash'] ?? null) !== self::contentHash($doc)) {
            $add('Orisinalitas', 'similarity', 'Cek kemiripan konten', 'review', 'Konten sudah berubah sejak cek terakhir. Cek ulang sebelum publish.');

            return ['state' => 'stale'];
        }

        $percent = (float) ($result['overall_percent'] ?? 0);
        $add('Orisinalitas', 'similarity', 'Cek kemiripan konten', $percent >= $threshold ? 'review' : 'pass',
            $percent >= $threshold
                ? "Kemiripan {$percent}% dengan sumber di internet. Tinjau bagian yang cocok; ini indikasi, bukan bukti plagiarisme."
                : "Kemiripan {$percent}% (di bawah batas tinjau {$threshold}%). Tetap indikasi, bukan jaminan orisinal.");

        return ['state' => 'done', 'percent' => $percent];
    }
}

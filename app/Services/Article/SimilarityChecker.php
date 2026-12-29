<?php

namespace App\Services\Article;

use App\Exceptions\ProviderException;
use App\Models\SeoArticle;
use App\Services\Instagram\ClaudeClient;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cek kemiripan konten (ART-01).
 *
 * Alur:
 *  1. Ambil beberapa kalimat khas dari artikel.
 *  2. Gemini mencari di Google halaman yang memuat kalimat itu.
 *  3. Sistem membuka halaman tersebut dan menghitung sendiri kemiripannya
 *     (potongan 5 kata yang sama), plus kalimat mana yang cocok.
 *  4. Claude memberi penilaian singkat atas bagian yang cocok (opsional).
 *
 * Hasilnya INDIKASI untuk ditinjau manusia, bukan bukti plagiarisme: kalimat
 * umum, kutipan, dan istilah teknis wajar muncul di banyak halaman.
 */
class SimilarityChecker
{
    private const UA = 'Mozilla/5.0 (compatible; DashboardOperasionalBot/1.0; +internal-article-check)';

    public function __construct(
        private GeminiSearch $search,
        private ClaudeClient $claude,
        private PublicUrlGuard $guard,
        private HtmlSanitizer $sanitizer,
    ) {
    }

    /**
     * @throws ProviderException|\RuntimeException
     */
    public function check(SeoArticle $article): array
    {
        $doc = ArticleDocument::fromHtml($this->sanitizer->clean($article->content_html));
        $text = $doc->text;

        if (TextTools::wordCount($text) < 80) {
            throw new \RuntimeException('Artikel terlalu pendek untuk dicek (minimal 80 kata).');
        }

        $samples = $this->sampleSentences($text, (int) config('article_seo.similarity.sample_sentences', 5));
        $candidates = $this->search->findPagesContaining($samples, (string) $article->title);

        $ownHosts = array_filter([$article->host(), $this->hostOf((string) $article->source_url)]);
        $articleShingles = TextTools::shingles($text);
        $articleSentences = array_values(array_filter(TextTools::sentences($text), fn ($s) => TextTools::wordCount($s) >= 8));
        $ratio = (float) config('article_seo.similarity.passage_ratio', 0.5);

        $sources = [];
        $passages = [];
        $covered = [];
        $notes = [];
        $skippedOwn = 0;

        foreach (array_slice($candidates, 0, (int) config('article_seo.similarity.max_sources', 8)) as $candidate) {
            $page = $this->fetchText($candidate['url']);
            if ($page === null) {
                $notes[] = 'Tidak bisa membuka: ' . ($candidate['title'] ?: $candidate['url']);
                continue;
            }
            if (in_array($this->hostOf($page['url']), $ownHosts, true)) {
                $skippedOwn++;
                continue;
            }

            $sourceShingles = TextTools::shingles($page['text']);
            $shared = array_intersect_key($articleShingles, $sourceShingles);
            if ($shared === []) {
                continue;
            }
            $covered += $shared;

            $matched = 0;
            foreach ($articleSentences as $sentence) {
                $own = TextTools::shingles($sentence);
                if ($own === []) {
                    continue;
                }
                $hit = count(array_intersect_key($own, $sourceShingles)) / count($own);
                if ($hit >= $ratio) {
                    $matched++;
                    $key = sha1($sentence);
                    if (!isset($passages[$key]) || $passages[$key]['percent'] < round($hit * 100)) {
                        $passages[$key] = ['text' => $sentence, 'source_url' => $page['url'], 'percent' => (int) round($hit * 100)];
                    }
                }
            }

            $sources[] = [
                'url' => $page['url'],
                'title' => $page['title'] ?: ($candidate['title'] ?: $this->hostOf($page['url'])),
                'percent' => round(count($shared) / max(1, count($articleShingles)) * 100, 1),
                'matched_sentences' => $matched,
            ];
        }

        if ($skippedOwn > 0) {
            $notes[] = "{$skippedOwn} halaman dari website sendiri diabaikan.";
        }

        usort($sources, fn ($a, $b) => $b['percent'] <=> $a['percent']);
        $passages = array_values($passages);
        usort($passages, fn ($a, $b) => $b['percent'] <=> $a['percent']);
        $passages = array_slice($passages, 0, 30);

        return [
            'overall_percent' => round(count($covered) / max(1, count($articleShingles)) * 100, 1),
            'sources' => $sources,
            'passages' => $passages,
            'sampled_sentences' => $samples,
            'candidates_found' => count($candidates),
            'notes' => $notes,
            'content_hash' => ArticleAnalyzer::contentHash($doc),
            'assessment' => $passages !== [] ? $this->assess($article, $passages) : null,
        ];
    }

    /** Kalimat khas: cukup panjang, tersebar dari awal sampai akhir artikel. */
    public function sampleSentences(string $text, int $count): array
    {
        $sentences = array_values(array_filter(
            TextTools::sentences($text),
            fn ($s) => ($w = TextTools::wordCount($s)) >= 12 && $w <= 45
        ));
        if (count($sentences) <= $count) {
            return array_map(fn ($s) => mb_strimwidth($s, 0, 300, ''), $sentences);
        }

        $step = count($sentences) / $count;
        $picked = [];
        for ($i = 0; $i < $count; $i++) {
            $picked[] = mb_strimwidth($sentences[(int) floor($i * $step + $step / 2)], 0, 300, '');
        }

        return $picked;
    }

    /** @return array{url:string, title:string, text:string}|null */
    private function fetchText(string $url): ?array
    {
        if (!$this->guard->isSafe($url)) {
            return null;
        }

        $guard = $this->guard;
        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => self::UA])
                ->withOptions(['allow_redirects' => [
                    'max' => 5,
                    'track_redirects' => true,
                    // Setiap tujuan pengalihan juga harus alamat publik.
                    'on_redirect' => function ($request, $response, $uri) use ($guard) {
                        if (!$guard->isSafe((string) $uri)) {
                            throw new \RuntimeException('Pengalihan ke alamat yang tidak diizinkan.');
                        }
                    },
                ]])
                ->get($url);
        } catch (\Throwable $e) {
            Log::info('Cek kemiripan: gagal membuka sumber.', ['error' => ProviderException::sanitise($e->getMessage())]);

            return null;
        }

        if (!$response->successful() || !str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            return null;
        }

        $finalUrl = $url;
        $history = $response->header('X-Guzzle-Redirect-History');
        if ($history !== '') {
            $hops = array_map('trim', explode(',', $history));
            $finalUrl = (string) end($hops);
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?>' . mb_substr((string) $response->body(), 0, 3 * 1024 * 1024), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $title = trim((string) ($xpath->query('//title')->item(0)?->textContent ?? ''));
        foreach (iterator_to_array($xpath->query('//script|//style|//noscript|//nav|//header|//footer|//aside|//form')) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $main = $xpath->query('//article')->item(0) ?? $xpath->query('//main')->item(0) ?? $xpath->query('//body')->item(0);
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) ($main?->textContent ?? '')));

        return $text === '' ? null : ['url' => $finalUrl, 'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'text' => $text];
    }

    /** Penilaian Claude atas kalimat yang cocok. Gagal = dilewati, hasil angka tetap tampil. */
    private function assess(SeoArticle $article, array $passages): ?array
    {
        if ((string) config('services.anthropic.key') === '') {
            return null;
        }

        $list = collect($passages)->take(12)->values()
            ->map(fn ($p, $i) => ($i + 1) . ". ({$p['percent']}% cocok) {$p['text']}")
            ->implode("\n");

        $system = 'Kamu editor konten SEO berbahasa Indonesia. Kamu menilai apakah kalimat yang mirip dengan halaman lain di internet wajar atau perlu ditulis ulang. Kamu tidak pernah menyimpulkan plagiarisme secara pasti.';
        $prompt = <<<PROMPT
        Artikel: "{$article->title}" (keyword: {$article->main_keyword})
        Kalimat berikut ditemukan mirip dengan halaman lain di internet:
        {$list}

        Untuk tiap nomor, beri label:
        - "umum": frasa umum, definisi baku, istilah teknis, nama produk/alamat — wajar sama.
        - "kutipan": kutipan/data yang wajar asal sumbernya disebut.
        - "tulis_ulang": kemungkinan disalin; sebaiknya ditulis ulang dengan kata sendiri.

        Jawab JSON: {"labels":[{"no":1,"label":"umum|kutipan|tulis_ulang","reason":"alasan singkat"}],"summary":"1-2 kalimat kesimpulan untuk editor, sebut ini indikasi bukan bukti"}
        PROMPT;

        try {
            $data = $this->claude->json($system, $prompt, 2000);
        } catch (\Throwable $e) {
            Log::info('Cek kemiripan: penilaian Claude dilewati.', ['error' => ProviderException::sanitise($e->getMessage())]);

            return null;
        }

        $labels = [];
        foreach ((array) ($data['labels'] ?? []) as $row) {
            $no = (int) ($row['no'] ?? 0);
            if ($no >= 1 && in_array($row['label'] ?? '', ['umum', 'kutipan', 'tulis_ulang'], true)) {
                $labels[$no - 1] = ['label' => $row['label'], 'reason' => mb_strimwidth((string) ($row['reason'] ?? ''), 0, 200, '…')];
            }
        }

        return ['labels' => $labels, 'summary' => mb_strimwidth((string) ($data['summary'] ?? ''), 0, 500, '…')];
    }

    private function hostOf(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === '' ? null : preg_replace('/^www\./', '', $host);
    }
}

<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Jobs\CheckArticleSimilarityJob;
use App\Models\SeoArticle;
use App\Models\SeoArticleVersion;
use App\Models\SeoContentBrief;
use App\Services\Article\ArticleDocument;
use App\Services\Article\ArticleImporter;
use App\Services\Article\ArticleWorkflow;
use App\Services\Article\ContentBriefGenerator;
use App\Services\Article\LinkChecker;
use App\Services\Article\TextDiff;
use App\Services\Article\TextTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Article SEO Checker: daftar artikel, editor, laporan, cek link, cek kemiripan,
 * ekspor, dan riwayat versi.
 */
class SeoArticleController extends Controller
{
    public function index(Request $request)
    {
        $articles = SeoArticle::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->query('q') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('main_keyword', 'like', $term)->orWhere('website', 'like', $term));
            })
            ->latest('updated_at')
            ->paginate(15, ['id', 'title', 'website', 'article_type', 'main_keyword', 'last_score', 'last_report', 'last_checked_at', 'similarity_status', 'updated_at'])
            ->withQueryString();

        $briefs = SeoContentBrief::latest()->limit(8)->get();

        return view('articles.index', compact('articles', 'briefs'));
    }

    public function create(Request $request)
    {
        return view('articles.form', ['article' => new SeoArticle(['article_type' => 'blog']), 'profiles' => config('article_seo.profiles')]);
    }

    public function store(Request $request, ArticleWorkflow $workflow)
    {
        $data = $this->validated($request);
        $article = $workflow->save(new SeoArticle(), $data, $request->user()?->id, $request->input('version_note') ?: 'Versi awal');

        return redirect()->route('articles.show', $article)->with('success', 'Artikel disimpan dan sudah diperiksa.');
    }

    public function import(Request $request, ArticleImporter $importer, ArticleWorkflow $workflow)
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'article_type' => ['nullable', Rule::in(array_keys(config('article_seo.profiles')))],
            'main_keyword' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $imported = $importer->fromUrl($data['url']);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (TextTools::wordCount(strip_tags($imported['content_html'])) < 50) {
            return back()->withInput()->with('error', 'Isi artikel di halaman itu tidak terbaca (kemungkinan dimuat dengan JavaScript). Tempel isi artikelnya secara manual.');
        }

        $article = $workflow->save(new SeoArticle(), $imported + [
            'article_type' => $data['article_type'] ?? 'blog',
            'main_keyword' => $data['main_keyword'] ?? null,
        ], $request->user()?->id, 'Diambil dari URL');

        return redirect()->route('articles.show', $article)
            ->with('success', 'Artikel diambil dari URL dan diperiksa. Cek ulang isinya, lalu lengkapi keyword utama dan keyword turunan lewat Edit.');
    }

    public function show(SeoArticle $article, ArticleWorkflow $workflow)
    {
        $report = $article->last_report;
        if (!is_array($report) || ($report['version'] ?? 0) !== 1) {
            $report = $workflow->recheck($article);
        }

        return view('articles.show', compact('article', 'report'));
    }

    public function edit(SeoArticle $article)
    {
        return view('articles.form', ['article' => $article, 'profiles' => config('article_seo.profiles')]);
    }

    public function update(Request $request, SeoArticle $article, ArticleWorkflow $workflow)
    {
        $workflow->save($article, $this->validated($request), $request->user()?->id, $request->input('version_note'));

        return redirect()->route('articles.show', $article)->with('success', 'Perubahan disimpan dan artikel sudah diperiksa ulang.');
    }

    public function destroy(SeoArticle $article)
    {
        $title = $article->title;
        $article->delete();

        return redirect()->route('articles.index')->with('success', "Artikel \"{$title}\" beserta riwayat versinya dihapus.");
    }

    public function recheck(SeoArticle $article, ArticleWorkflow $workflow)
    {
        $workflow->recheck($article);

        return back()->with('success', 'Artikel diperiksa ulang.');
    }

    public function checkLinks(SeoArticle $article, LinkChecker $checker, ArticleWorkflow $workflow)
    {
        $report = $workflow->recheck($article);
        $urls = collect($report['links']['internal'] ?? [])->merge($report['links']['external'] ?? [])->pluck('url')->filter()->unique()->values()->all();

        if ($urls === []) {
            return back()->with('error', 'Tidak ada link yang bisa dicek. Link relatif baru bisa dicek bila kolom website diisi.');
        }

        $article->forceFill(['link_status' => $checker->check($urls), 'link_checked_at' => now()])->save();
        $workflow->recheck($article);

        $max = (int) config('article_seo.link_check.max_links', 40);

        return back()->with('success', 'Status ' . min(count($urls), $max) . ' link sudah dicek.' . (count($urls) > $max ? " (Hanya {$max} link pertama yang dicek.)" : ''));
    }

    public function checkSimilarity(SeoArticle $article)
    {
        if ($article->isCheckingSimilarity()) {
            return back()->with('error', 'Artikel ini sedang diperiksa. Tunggu sampai selesai.');
        }

        $article->forceFill(['similarity_status' => SeoArticle::SIMILARITY_QUEUED])->save();
        CheckArticleSimilarityJob::dispatch($article);

        return back()->with('success', 'Cek kemiripan dimulai. Biasanya selesai dalam 1–3 menit; halaman ini akan memuat ulang sendiri.');
    }

    public function suggestMeta(Request $request, ContentBriefGenerator $generator)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'main_keyword' => ['nullable', 'string', 'max:255'],
            'content_html' => ['nullable', 'string', 'max:1000000'],
        ]);

        $excerpt = mb_strimwidth(ArticleDocument::fromHtml(app(\App\Services\Article\HtmlSanitizer::class)->clean($data['content_html'] ?? ''))->text, 0, 2500, '…');

        try {
            $options = $generator->suggestMeta($data['title'], (string) ($data['main_keyword'] ?? ''), $excerpt);
        } catch (ProviderException $e) {
            Log::warning('Saran meta gagal.', $e->context());

            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['options' => $options]);
    }

    public function export(SeoArticle $article, ArticleWorkflow $workflow): StreamedResponse
    {
        $report = $workflow->recheck($article);
        $filename = 'cek-artikel-' . (TextTools::slugify($article->title) ?: $article->id) . '.csv';

        return response()->streamDownload(function () use ($article, $report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $row = fn (array $cells) => fputcsv($out, $cells, ';');

            $row(['Artikel', $article->title]);
            $row(['Website', (string) $article->website]);
            $row(['Jenis', $report['profile_label']]);
            $row(['Skor checklist', $report['score'] . '%']);
            $row(['Kesimpulan', $report['summary']['verdict']]);
            $row([]);
            $row(['CHECKLIST']);
            $row(['Kelompok', 'Pemeriksaan', 'Status', 'Keterangan']);
            foreach ($report['checks'] as $check) {
                $row([$check['group'], $check['label'], ['pass' => 'Lolos', 'review' => 'Perlu review', 'info' => 'Info'][$check['status']], $check['message']]);
            }
            $row([]);
            $row(['KEYWORD UTAMA', (string) $report['keyword']['keyword'], 'Jumlah: ' . $report['keyword']['count'], 'Kepadatan: ' . $report['keyword']['density'] . '%']);
            foreach ($report['keyword']['places'] as $place) {
                $row([$place['place'], ['exact' => 'Ada', 'variant' => 'Variasi', 'missing' => 'Tidak ada', 'empty' => 'Kosong'][$place['state']] ?? $place['state'], $place['detail'] ?? '']);
            }
            $row([]);
            $row(['KEYWORD TURUNAN', 'Sumber', 'Jumlah', 'Variasi', 'Lokasi', 'Status']);
            foreach ($report['secondary']['rows'] as $kw) {
                $row([$kw['keyword'], $kw['source'] === 'saran' ? 'Saran otomatis' : 'Tim', $kw['count'], $kw['variations'], implode(', ', $kw['locations']), ['found' => 'Ada', 'variant' => 'Variasi', 'missing' => 'Tidak ada'][$kw['status']]]);
            }
            $row([]);
            $row(['LINK', 'Jenis', 'Anchor text', 'Status']);
            foreach (['internal' => 'Internal', 'external' => 'Eksternal'] as $type => $label) {
                foreach ($report['links'][$type] as $link) {
                    $row([$link['url'] ?? $link['href'], $label, $link['text'], $link['status']['label'] ?? 'Belum dicek']);
                }
            }
            $row([]);
            $row(['HEADING', 'Level', 'Catatan']);
            foreach ($report['headings']['items'] as $heading) {
                $row([$heading['text'], 'H' . $heading['level'], $heading['issue'] ?? '']);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function versions(Request $request, SeoArticle $article)
    {
        $versions = $article->versions()->with('user:id,name')->get();
        $compare = null;

        if ($request->filled(['a', 'b'])) {
            $a = $versions->firstWhere('id', (int) $request->query('a'));
            $b = $versions->firstWhere('id', (int) $request->query('b'));
            if ($a && $b) {
                [$old, $new] = $a->version <= $b->version ? [$a, $b] : [$b, $a];
                $compare = [
                    'old' => $old,
                    'new' => $new,
                    'fields' => collect([
                        'Judul' => 'title', 'Keyword utama' => 'main_keyword', 'Meta title' => 'meta_title',
                        'Meta description' => 'meta_description', 'Slug' => 'slug',
                    ])->map(fn ($field) => ['old' => (string) $old->{$field}, 'new' => (string) $new->{$field}])
                        ->put('Keyword turunan', ['old' => implode(', ', $old->secondaryKeywords()), 'new' => implode(', ', $new->secondaryKeywords())])
                        ->filter(fn ($pair) => $pair['old'] !== $pair['new'])
                        ->all(),
                    'diff' => TextDiff::blocks(
                        ArticleDocument::fromHtml((string) $old->content_html)->blocks,
                        ArticleDocument::fromHtml((string) $new->content_html)->blocks,
                    ),
                ];
            }
        }

        return view('articles.versions', compact('article', 'versions', 'compare'));
    }

    public function version(SeoArticle $article, SeoArticleVersion $version)
    {
        return view('articles.version', compact('article', 'version'));
    }

    private function validated(Request $request): array
    {
        $request->merge([
            'website' => $this->normalizeWebsite((string) $request->input('website')),
            'slug' => trim((string) $request->input('slug'), " /") ?: null,
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'article_type' => ['required', Rule::in(array_keys(config('article_seo.profiles')))],
            'main_keyword' => ['nullable', 'string', 'max:255'],
            'secondary_team' => ['nullable', 'string', 'max:5000'],
            'secondary_suggested' => ['nullable', 'string', 'max:5000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'slug' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'content_html' => ['nullable', 'string', 'max:1000000'],
            'version_note' => ['nullable', 'string', 'max:255'],
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'source_url.url' => 'URL artikel tidak valid (harus diawali https://).',
        ]);

        $split = fn (?string $text) => collect(preg_split('/[\r\n,]+/', (string) $text))->map(fn ($k) => trim($k))->filter()->values();
        $team = $split($data['secondary_team'] ?? '')->map(fn ($k) => ['keyword' => $k, 'source' => 'tim']);
        $suggested = $split($data['secondary_suggested'] ?? '')->map(fn ($k) => ['keyword' => $k, 'source' => 'saran']);

        $data['secondary_keywords'] = $team->merge($suggested)->unique(fn ($row) => mb_strtolower($row['keyword']))->values()->all();
        unset($data['secondary_team'], $data['secondary_suggested'], $data['version_note']);

        return $data;
    }

    private function normalizeWebsite(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $host = parse_url(str_contains($value, '://') ? $value : 'https://' . $value, PHP_URL_HOST);

        return $host ? preg_replace('/^www\./', '', strtolower($host)) : $value;
    }
}

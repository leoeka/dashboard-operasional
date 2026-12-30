<?php

use App\Jobs\CheckArticleSimilarityJob;
use App\Models\SeoArticle;
use App\Models\SeoContentBrief;
use App\Models\User;
use App\Services\Article\ArticleAnalyzer;
use App\Services\Article\ArticleWorkflow;
use App\Services\Article\HtmlSanitizer;
use App\Services\Article\PublicUrlGuard;
use App\Services\Article\TextDiff;
use App\Services\Article\TextTools;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config([
        'services.anthropic.key' => 'test-key',
        'services.anthropic.model' => 'claude-sonnet-5-5',
        'services.anthropic.version' => '2026-10-21',
        'gemini.api_key' => 'gemini-test',
    ]);
    // Tes tidak boleh bergantung pada DNS sungguhan.
    app()->instance(PublicUrlGuard::class, new class extends PublicUrlGuard {
        public function isSafe(string $url): bool
        {
            return !str_contains($url, '127.0.0.1');
        }
    });
});

function artClaude(array $payload): array
{
    return ['content' => [['type' => 'text', 'text' => json_encode($payload)]], 'stop_reason' => 'end_turn'];
}

function artParagraph(int $words, string $seed = 'pembahasan'): string
{
    return trim(str_repeat($seed . ' website villa yang rapi membantu tamu memesan kamar langsung. ', (int) ceil($words / 9)));
}

function artHtml(): string
{
    return '<p>Jasa pembuatan website villa bali membantu pemilik villa menerima booking langsung tanpa komisi.</p>'
        . '<h2>Kenapa villa butuh website sendiri</h2><p>' . artParagraph(200) . '</p>'
        . '<h4>Detail yang melompat</h4><p>' . artParagraph(120, 'detail') . '</p>'
        . '<h2>Fitur booking online</h2><p>' . artParagraph(200, 'fitur') . ' Lihat <a href="/layanan/website">paket website</a> dan <a href="https://developers.google.com/search">panduan Google</a>.</p>'
        . '<p><img src="https://exitobali.com/a.jpg" alt="Contoh website villa"><img src="https://exitobali.com/b.jpg"></p>'
        . '<h2>FAQ</h2><p>' . artParagraph(100, 'tanya') . '</p>';
}

function artArticle(array $overrides = []): SeoArticle
{
    $article = new SeoArticle(array_merge([
        'title' => 'Jasa Pembuatan Website Villa Bali untuk Booking Langsung',
        'website' => 'exitobali.com',
        'article_type' => 'blog',
        'main_keyword' => 'jasa pembuatan website villa bali',
        'secondary_keywords' => [['keyword' => 'booking online', 'source' => 'tim'], ['keyword' => 'website hotel murah', 'source' => 'saran']],
        'meta_title' => 'Jasa Pembuatan Website Villa Bali | Exito Bali',
        'meta_description' => 'Jasa pembuatan website villa bali dengan booking online langsung, tanpa komisi OTA. Konsultasi gratis dengan tim Exito Bali.',
        'slug' => 'jasa-pembuatan-website-villa-bali',
        'content_html' => artHtml(),
    ], $overrides));

    return app(ArticleWorkflow::class)->save($article, [], null, 'tes');
}

function artCheck(array $report, string $key): ?array
{
    return collect($report['checks'])->firstWhere('key', $key);
}

it('cleans pasted html: drops scripts, event handlers and javascript links but keeps structure', function () {
    $clean = app(HtmlSanitizer::class)->clean('<div style="color:red"><h2 onclick="x()">Judul</h2><script>alert(1)</script><p>Isi <a href="javascript:alert(1)">bahaya</a> <a href="/ok" target="_blank">aman</a></p></div>');

    expect($clean)->toContain('<h2>Judul</h2>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript')
        ->not->toContain('style=')
        ->toContain('href="/ok"')
        ->toContain('noopener');
});

it('turns plain text with markdown-style headings into html', function () {
    $html = app(HtmlSanitizer::class)->fromPlainText("## Subjudul\nParagraf satu.\n\n- poin a\n- poin b");

    expect($html)->toContain('<h2>Subjudul</h2>')->toContain('<p>Paragraf satu.</p>')->toContain('<li>poin a</li>');
});

it('checks heading structure, using the article title as H1 and flagging skipped levels', function () {
    $report = artArticle()->last_report;

    expect($report['headings']['counts'])->toBe(['h1' => 1, 'h2' => 3, 'h3' => 0])
        ->and($report['headings']['h1_from_title'])->toBeTrue()
        ->and(artCheck($report, 'h1')['status'])->toBe('pass')
        ->and(artCheck($report, 'heading_order')['status'])->toBe('review')
        ->and(artCheck($report, 'heading_order')['message'])->toContain('H2 ke H4');

    $two = artArticle(['content_html' => '<h1>Satu</h1><p>a</p><h1>Dua</h1><p>b</p>'])->last_report;
    expect(artCheck($two, 'h1')['status'])->toBe('review')->and(artCheck($two, 'h1')['message'])->toContain('2 H1');
});

it('counts the main keyword with word boundaries and reports where it is placed', function () {
    $report = artArticle()->last_report;
    $places = collect($report['keyword']['places'])->pluck('state', 'place');

    expect($report['keyword']['count'])->toBe(1)
        ->and($places['Judul (H1)'])->toBe('exact')
        ->and($places['Paragraf pembuka'])->toBe('exact')
        ->and($places['Slug / URL'])->toBe('exact')
        ->and($places['Meta description'])->toBe('exact')
        ->and(artCheck($report, 'kw_body')['status'])->toBe('pass');

    expect(TextTools::countPhrase('seorang ahli seo bali', 'seo'))->toBe(1)
        ->and(TextTools::countPhrase('SEO-nya bagus, seo!', 'seo'))->toBe(2);
});

it('flags keyword stuffing above the profile guideline', function () {
    $stuffed = '<p>' . str_repeat('jasa seo bali terbaik. ', 40) . '</p>';
    $report = artArticle(['main_keyword' => 'jasa seo bali', 'content_html' => $stuffed])->last_report;

    expect(artCheck($report, 'kw_body')['status'])->toBe('review')
        ->and(artCheck($report, 'kw_body')['message'])->toContain('berlebihan');
});

it('reports secondary keyword coverage, separating team and suggested keywords', function () {
    $report = artArticle()->last_report;
    $rows = collect($report['secondary']['rows'])->keyBy('keyword');

    expect($rows['booking online']['status'])->toBe('found')
        ->and($rows['booking online']['source'])->toBe('tim')
        ->and($rows['booking online']['locations'])->toContain('Subjudul')
        ->and($rows['website hotel murah']['status'])->toBe('missing')
        ->and($rows['website hotel murah']['source'])->toBe('saran')
        ->and(artCheck($report, 'secondary')['status'])->toBe('review');
});

it('checks metadata length, slug format and duplicates on the same website', function () {
    artArticle(['title' => 'Artikel lama']);
    $report = artArticle(['slug' => 'Jasa Website_Villa', 'meta_title' => 'Pendek'])->last_report;

    expect(artCheck($report, 'meta_title')['status'])->toBe('review')
        ->and(artCheck($report, 'slug')['status'])->toBe('review')
        ->and(artCheck($report, 'meta_duplicate')['status'])->toBe('review')
        ->and($report['meta']['duplicates'][0]['field'])->toBe('Meta description');
});

it('classifies internal and external links and flags images without alt text', function () {
    $report = artArticle()->last_report;

    expect($report['links']['internal'][0]['url'])->toBe('https://exitobali.com/layanan/website')
        ->and($report['links']['external'][0]['url'])->toBe('https://developers.google.com/search')
        ->and(artCheck($report, 'images')['status'])->toBe('review')
        ->and(artCheck($report, 'images')['message'])->toContain('1 dari 2')
        ->and(artCheck($report, 'similarity')['status'])->toBe('review');
});

it('saves, analyses and versions an article through the form', function () {
    $this->actingAs($user = User::factory()->create());

    $this->post(route('articles.store'), [
        'title' => 'Website Villa',
        'website' => 'https://www.exitobali.com/blog',
        'article_type' => 'blog',
        'main_keyword' => 'website villa',
        'secondary_team' => "booking online\nkamar villa",
        'secondary_suggested' => 'website resort',
        'content_html' => '<p>Website villa membantu booking online.</p><script>x</script>',
    ])->assertRedirect();

    $article = SeoArticle::firstOrFail();
    expect($article->website)->toBe('exitobali.com')
        ->and($article->content_html)->not->toContain('script')
        ->and($article->secondaryBySource('tim'))->toBe(['booking online', 'kamar villa'])
        ->and($article->secondaryBySource('saran'))->toBe(['website resort'])
        ->and($article->last_score)->not->toBeNull()
        ->and($article->versions()->count())->toBe(1);

    $this->get(route('articles.show', $article))->assertOk()->assertSee('Rincian pemeriksaan');
    $this->get(route('articles.edit', $article))->assertOk();

    $payload = ['title' => 'Website Villa', 'website' => 'exitobali.com', 'article_type' => 'blog', 'main_keyword' => 'website villa',
        'secondary_team' => "booking online\nkamar villa", 'secondary_suggested' => 'website resort'];

    $this->put(route('articles.update', $article), $payload + ['content_html' => '<p>Website villa membantu booking online.</p><h2>Baru</h2><p>Tambahan.</p>', 'version_note' => 'tambah bagian'])->assertRedirect();
    $this->put(route('articles.update', $article), $payload + ['content_html' => '<p>Website villa membantu booking online.</p><h2>Baru</h2><p>Tambahan.</p>'])->assertRedirect();

    $versions = $article->versions()->get();
    expect($versions)->toHaveCount(2)
        ->and($versions->first()->note)->toBe('tambah bagian')
        ->and($versions->first()->user_id)->toBe($user->id);

    $this->get(route('articles.versions', ['article' => $article, 'a' => $versions->last()->id, 'b' => $versions->first()->id]))
        ->assertOk()->assertSee('Versi 1 → Versi 2')->assertSee('Tambahan.');
    $this->get(route('articles.version', [$article, $versions->last()]))->assertOk();
});

it('imports a published article from its url', function () {
    $this->actingAs(User::factory()->create());
    $body = '<html><head><title>Panduan Website Villa | Exito</title><meta name="description" content="Panduan lengkap."></head><body>'
        . '<header><nav>Menu Beranda Layanan</nav></header><article><h1>Panduan Website Villa</h1><div class="entry-content"><p>' . artParagraph(120) . '</p><h2>Langkah</h2><p>' . artParagraph(60) . '</p></div></article>'
        . '<footer>Hak cipta</footer></body></html>';
    Http::fake(['exitobali.com/*' => Http::response($body, 200, ['Content-Type' => 'text/html'])]);

    $this->post(route('articles.import'), ['url' => 'https://www.exitobali.com/blog/panduan-website-villa/', 'main_keyword' => 'website villa'])->assertRedirect();

    $article = SeoArticle::firstOrFail();
    expect($article->title)->toBe('Panduan Website Villa')
        ->and($article->meta_title)->toBe('Panduan Website Villa | Exito')
        ->and($article->meta_description)->toBe('Panduan lengkap.')
        ->and($article->slug)->toBe('panduan-website-villa')
        ->and($article->website)->toBe('exitobali.com')
        ->and($article->content_html)->toContain('<h2>Langkah</h2>')
        ->not->toContain('Hak cipta');
});

it('imports articles from themes that put sidebar classes on the page wrapper', function () {
    $this->actingAs(User::factory()->create());
    $body = '<html><head><title>Jasa Web</title></head><body class="page ast-right-sidebar elementor-page"><header>Menu</header>'
        . '<div class="site-content has-sidebar"><div data-elementor-type="wp-page" class="elementor"><h1>Jasa Pembuatan Web</h1><p>' . artParagraph(120) . '</p>'
        . '<div class="share-buttons">Bagikan sekarang</div><h2>Paket</h2><p>' . artParagraph(60) . '</p></div></div>'
        . '<div id="secondary" class="widget-area">Artikel terbaru lainnya</div><footer>Hak cipta</footer></body></html>';
    Http::fake(['exitobali.com/*' => Http::response($body, 200, ['Content-Type' => 'text/html'])]);

    $this->post(route('articles.import'), ['url' => 'https://www.exitobali.com/jasa-pembuatan-web-terpercaya/'])->assertRedirect();

    $article = SeoArticle::firstOrFail();
    expect($article->content_html)->toContain('<h2>Paket</h2>')
        ->not->toContain('Bagikan sekarang')
        ->not->toContain('Artikel terbaru lainnya')
        ->not->toContain('Hak cipta');
});

it('shows a clear error when the import url cannot be opened', function () {
    $this->actingAs(User::factory()->create());
    Http::fake(['*' => Http::response('nope', 404)]);

    $this->post(route('articles.import'), ['url' => 'https://exitobali.com/hilang'])->assertSessionHas('error', 'Halaman tidak bisa dibuka (HTTP 404).');
    expect(SeoArticle::count())->toBe(0);
});

it('checks link status and marks broken links for review', function () {
    $this->actingAs(User::factory()->create());
    $article = artArticle();
    Http::fake([
        'exitobali.com/layanan/website' => Http::response('', 404),
        'developers.google.com/*' => Http::response('', 200),
    ]);

    $this->post(route('articles.check-links', $article))->assertSessionHas('success');

    $article->refresh();
    expect($article->link_status['https://exitobali.com/layanan/website']['state'])->toBe('broken')
        ->and($article->link_status['https://developers.google.com/search']['state'])->toBe('ok')
        ->and(artCheck($article->last_report, 'broken_links')['status'])->toBe('review');
});

it('checks similarity: finds sources via gemini, computes overlap itself and skips its own website', function () {
    $article = artArticle(['content_html' => '<p>' . implode(' ', [
        'Website villa yang cepat dan mudah dipakai membuat calon tamu lebih percaya untuk memesan kamar secara langsung.',
        collect(range(1, 10))->map(fn ($i) => "Bagian {$i} menjelaskan langkah ke-{$i} untuk villa nomor {$i} di Ubud.")->implode(' '),
        'Kalimat unik ini hanya ditulis oleh tim kami untuk menjelaskan layanan pembuatan website villa di Bali dengan detail.',
    ]) . '</p>']);

    $copied = '<html><head><title>Blog Pesaing</title></head><body><article><p>Menurut kami, website villa yang cepat dan mudah dipakai membuat calon tamu lebih percaya untuk memesan kamar secara langsung. Lainnya.</p></article></body></html>';
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'content' => ['parts' => [['text' => '{"sources":[{"url":"https://pesaing.com/blog","title":"Blog Pesaing"}]}']]],
            'groundingMetadata' => ['groundingChunks' => [
                ['web' => ['uri' => 'https://pesaing.com/blog', 'title' => 'pesaing.com']],
                ['web' => ['uri' => 'https://exitobali.com/blog/asli', 'title' => 'exitobali.com']],
            ]],
        ]]]),
        'pesaing.com/*' => Http::response($copied, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        'exitobali.com/*' => Http::response('<html><body><article><p>' . e(strip_tags($article->content_html)) . '</p></article></body></html>', 200, ['Content-Type' => 'text/html']),
        'api.anthropic.com/*' => Http::response(artClaude(['labels' => [['no' => 1, 'label' => 'tulis_ulang', 'reason' => 'Kalimat sama persis.']], 'summary' => 'Satu kalimat sebaiknya ditulis ulang. Ini indikasi, bukan bukti.'])),
    ]);

    (new CheckArticleSimilarityJob($article))->handle(app(\App\Services\Article\SimilarityChecker::class), app(ArticleWorkflow::class));

    $article->refresh();
    $result = $article->similarity_result;
    expect($article->similarity_status)->toBe('done')
        ->and($result['sources'])->toHaveCount(1)
        ->and($result['sources'][0]['url'])->toBe('https://pesaing.com/blog')
        ->and($result['overall_percent'])->toBeGreaterThan(0)->toBeLessThan(50)
        ->and($result['passages'][0]['text'])->toContain('calon tamu lebih percaya')
        ->and($result['assessment']['labels'][0]['label'])->toBe('tulis_ulang')
        ->and($result['notes'])->toContain('1 halaman dari website sendiri diabaikan.')
        ->and(artCheck($article->last_report, 'similarity')['status'])->toBe('pass');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'generativelanguage') && isset($r->data()['tools'][0]['google_search']));
});

it('records a readable error when gemini is not configured', function () {
    config(['gemini.api_key' => '']);
    $article = artArticle(['content_html' => '<p>' . artParagraph(120) . '</p>']);

    (new CheckArticleSimilarityJob($article))->handle(app(\App\Services\Article\SimilarityChecker::class), app(ArticleWorkflow::class));

    expect($article->fresh()->similarity_status)->toBe('failed')
        ->and($article->fresh()->similarity_result['error'])->toBe('API key Gemini belum diisi di server.');
});

it('queues the similarity check from the report page', function () {
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $article = artArticle();

    $this->post(route('articles.check-similarity', $article))->assertSessionHas('success');

    expect($article->fresh()->similarity_status)->toBe('queued');
    Queue::assertPushed(CheckArticleSimilarityJob::class);
});

it('marks the similarity result stale once the content changes', function () {
    $article = artArticle();
    $hash = $article->last_report['content_hash'];
    $article->forceFill(['similarity_status' => 'done', 'similarity_result' => ['overall_percent' => 2, 'content_hash' => $hash]])->save();
    $workflow = app(ArticleWorkflow::class);

    expect(artCheck($workflow->recheck($article), 'similarity')['status'])->toBe('pass');

    $workflow->save($article, ['content_html' => $article->content_html . '<p>Paragraf baru.</p>'], null);
    expect(artCheck($article->fresh()->last_report, 'similarity')['message'])->toContain('berubah');
});

it('generates a brief with claude, lets the writer edit the outline and turns it into an article', function () {
    $this->actingAs(User::factory()->create());
    Http::fake(['api.anthropic.com/*' => Http::response(artClaude([
        'title_options' => ['Jasa Website Villa Bali: Panduan Lengkap'],
        'intent_summary' => 'Pemilik villa mencari jasa pembuat website.',
        'angle' => 'Fokus booking langsung',
        'word_count_target' => 1200,
        'outline' => [
            ['level' => 'h1', 'text' => 'Jasa Website Villa Bali', 'points' => []],
            ['level' => 'h2', 'text' => 'Kenapa butuh website', 'points' => ['Komisi OTA', 'Kepercayaan tamu']],
            ['level' => 'h3', 'text' => 'Contoh fitur', 'points' => ['Kalender booking']],
        ],
        'must_cover' => ['Harga [data perlu dicek]'],
        'faq' => ['Berapa lama pembuatan?'],
        'suggested_secondary_keywords' => ['website resort bali'],
        'meta_title' => 'Jasa Website Villa Bali untuk Booking Langsung',
        'meta_description' => 'Panduan memilih jasa website villa bali.',
        'slug' => 'Jasa Website Villa Bali',
        'notes_for_writer' => 'Sertakan studi kasus.',
    ]))]);

    $this->post(route('articles.briefs.store'), [
        'main_keyword' => 'jasa website villa bali', 'secondary' => "booking langsung\nwebsite villa",
        'audience' => 'Pemilik villa', 'intent' => 'commercial', 'website' => 'exitobali.com',
    ])->assertRedirect();

    $brief = SeoContentBrief::firstOrFail();
    expect($brief->brief['slug'])->toBe('jasa-website-villa-bali')
        ->and($brief->outlineText())->toContain("## Kenapa butuh website\n- Komisi OTA");

    $this->get(route('articles.briefs.show', $brief))->assertOk()->assertSee('Kenapa butuh website');

    $this->put(route('articles.briefs.update', $brief), ['outline_text' => "# Jasa Website Villa Bali\n## Kenapa butuh website\n- Komisi OTA\n## Biaya pembuatan\n- Rentang harga"])->assertSessionHas('success');
    expect(collect($brief->fresh()->outline())->pluck('text')->all())->toContain('Biaya pembuatan');

    $this->post(route('articles.briefs.to-article', $brief))->assertRedirect();
    $article = SeoArticle::firstOrFail();
    expect($article->title)->toBe('Jasa Website Villa Bali')
        ->and($article->content_html)->toContain('<h2>Biaya pembuatan</h2>')
        ->and($article->secondaryBySource('tim'))->toBe(['booking langsung', 'website villa'])
        ->and($article->secondaryBySource('saran'))->toBe(['website resort bali'])
        ->and($brief->fresh()->seo_article_id)->toBe($article->id);
});

it('suggests metadata options as json', function () {
    $this->actingAs(User::factory()->create());
    Http::fake(['api.anthropic.com/*' => Http::response(artClaude(['options' => [
        ['meta_title' => 'Jasa Website Villa Bali | Exito', 'meta_description' => 'Website villa dengan booking langsung.', 'slug' => 'Jasa Website Villa'],
    ]]))]);

    $this->postJson(route('articles.suggest-meta'), ['title' => 'Website Villa', 'main_keyword' => 'website villa', 'content_html' => '<p>Isi</p>'])
        ->assertOk()
        ->assertJsonPath('options.0.slug', 'jasa-website-villa');
});

it('exports the report as csv and renders the list pages', function () {
    $this->actingAs(User::factory()->create());
    $article = artArticle();

    $csv = $this->get(route('articles.export', $article))->assertOk()->streamedContent();
    expect($csv)->toContain('CHECKLIST')->toContain('booking online');

    $this->get(route('articles.index'))->assertOk()->assertSee($article->title);
    $this->get(route('articles.create'))->assertOk();
    $this->get(route('articles.briefs.create'))->assertOk();
});

it('diffs article blocks', function () {
    $diff = TextDiff::blocks(
        [['type' => 'h2', 'text' => 'A'], ['type' => 'p', 'text' => 'lama']],
        [['type' => 'h2', 'text' => 'A'], ['type' => 'p', 'text' => 'baru']],
    );

    expect(collect($diff)->pluck('op')->all())->toBe(['same', 'removed', 'added']);
});

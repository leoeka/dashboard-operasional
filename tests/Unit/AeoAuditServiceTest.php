<?php

use App\Services\AeoAuditService;
use App\Services\SitePageFetcher;

it('recognizes answer-ready content and reports missing AEO signals', function () {
    $html = <<<'HTML'
    <html><head>
      <meta property="article:modified_time" content="2026-10-01">
      <script type="application/ld+json">{"@context":"https://schema.org","@type":"FAQPage","dateModified":"2026-10-01"}</script>
    </head><body>
        <h1>FAQ: SEO</h1><article>
      <h2>Apa itu SEO?</h2>
      <p>SEO adalah proses meningkatkan visibilitas halaman website pada hasil pencarian organik.</p>
      <h2>Bagaimana cara memulai?</h2>
      <p>Mulailah dengan riset kata kunci, audit teknis, dan susun konten yang menjawab kebutuhan pengguna.</p>
      <a href="https://www.example.org/source">Sumber penelitian</a>
      <time datetime="2026-10-01">1 Oktober 2026</time>
      </article></body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/faq');

    expect($result['status'])->toBe('ok')
        ->and($result['score'])->toBe(100)
        ->and($result['issues'])->toBe([]);
});

it('flags missing direct answers, FAQ schema, evidence, and freshness', function () {
    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml('<html><body><h1>Welcome</h1><p>General content.</p></body></html>', 'https://example.test/');

    expect($result['score'])->toBeLessThan(100)
        ->and($result['issues'])->toHaveCount(6);
});

it('finds an answer after a wrapped FAQ heading like the Bali Dolphin card layout', function () {
    $html = <<<'HTML'
    <html><body><main><article>
      <div class="faq-card">
        <div class="faq-header"><h3>What can visitors see at the park?</h3></div>
        <p>Visitors can enjoy dolphin presentations and learn about marine conservation.</p>
      </div>
    </article></main></body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/faq');

    expect(collect($result['checks'])->firstWhere('id', 'direct_answers')['status'])->toBe('pass')
        ->and(collect($result['checks'])->firstWhere('id', 'direct_answers')['detail'])->toContain('1 pertanyaan');
});

it('continues to find a direct paragraph sibling after an h3 question', function () {
    $html = <<<'HTML'
    <html><body><main>
      <h3>What is included in the visit?</h3>
      <p>The visit includes access to the marine park and its scheduled presentations.</p>
    </main></body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/');

    expect(collect($result['checks'])->firstWhere('id', 'direct_answers')['status'])->toBe('pass');
});

it('does not use a later question heading as an answer', function () {
    $html = <<<'HTML'
    <html><body><main>
      <h3>What is included in the visit?</h3>
      <h3>Park opening details</h3>
      <p>The park is open every day for scheduled visitor sessions.</p>
    </main></body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/');

    expect(collect($result['checks'])->firstWhere('id', 'direct_answers')['status'])->toBe('warn')
        ->and(collect($result['checks'])->firstWhere('id', 'direct_answers')['detail'])->toContain('0 pertanyaan');
});

it('counts external references in content but excludes social footer and ticket CTA links', function () {
    $html = <<<'HTML'
    <html><body>
      <main><article>
        <p>The conservation status is documented by the <a href="https://www.iucnredlist.org/species/123">IUCN Red List</a>.</p>
        <button><a href="https://globaltix.com/en">BUY TICKETS</a></button>
      </article></main>
      <footer><a href="https://www.instagram.com/example">Instagram</a></footer>
    </body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/');
    $sourceCheck = collect($result['checks'])->firstWhere('id', 'source_evidence');

    expect($sourceCheck['status'])->toBe('pass')
        ->and($sourceCheck['detail'])->toContain('iucnredlist.org')
        ->and($sourceCheck['detail'])->not->toContain('instagram.com')
        ->and($sourceCheck['detail'])->not->toContain('globaltix.com');
});

it('does not count only footer social links and ticket booking CTAs as sources', function () {
    $html = <<<'HTML'
    <html><body><main><p>Content is available for visitors to review.</p>
      <a class="button" href="https://globaltix.com/en">BUY TICKETS</a>
    </main><footer><a href="https://www.instagram.com/example">Instagram</a></footer></body></html>
    HTML;

    $service = new AeoAuditService(app(SitePageFetcher::class));
    $result = $service->analyzeHtml($html, 'https://example.test/');

    expect(collect($result['checks'])->firstWhere('id', 'source_evidence')['status'])->toBe('warn');
});

      it('gives meaningful credit to one clear question and concise answer without requiring FAQ schema', function () {
          $html = <<<'HTML'
          <html><body><main>
            <h1>Apa itu SEO?</h1>
            <p>SEO adalah cara meningkatkan visibilitas website pada hasil pencarian organik.</p>
          </main></body></html>
          HTML;

          $service = new AeoAuditService(app(SitePageFetcher::class));
          $result = $service->analyzeHtml($html, 'https://example.test/');

          expect($result['score'])->toBe(45)
        ->and(collect($result['checks'])->firstWhere('id', 'question_headings')['status'])->toBe('pass')
        ->and(collect($result['checks'])->firstWhere('id', 'direct_answers')['status'])->toBe('pass')
        ->and(collect($result['checks'])->firstWhere('id', 'faq_schema')['status'])->toBe('warn');
      });


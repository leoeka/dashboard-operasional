<?php

use App\Services\SitePageFetcher;
use App\Services\TechnicalSeoService;
use Illuminate\Support\Facades\Http;

uses(Tests\TestCase::class);

function tech(): TechnicalSeoService
{
    return new TechnicalSeoService(new SitePageFetcher());
}

it('extracts Sitemap URLs from robots.txt', function () {
    $robots = <<<TXT
    User-agent: *
    Disallow: /wp-admin/
    Sitemap: https://acme.test/sitemap.xml
    Sitemap:   https://acme.test/news-sitemap.xml
    TXT;

    expect(tech()->sitemapUrlsFromRobots($robots))
        ->toBe(['https://acme.test/sitemap.xml', 'https://acme.test/news-sitemap.xml']);
});

it('returns no Sitemap URLs when robots.txt has none', function () {
    expect(tech()->sitemapUrlsFromRobots("User-agent: *\nDisallow:\n"))->toBe([]);
});

it('counts <loc> entries in a sitemap', function () {
    $xml = '<urlset><url><loc>https://a.test/1</loc></url><url><loc> https://a.test/2 </loc></url></urlset>';

    expect(tech()->countLocs($xml))->toBe(2)
        ->and(tech()->countLocs('<sitemapindex></sitemapindex>'))->toBe(0);
});

it('collects only same-host links from homepage HTML', function () {
    $html = '<a href="/menu">m</a> <a href="https://acme.test/about">a</a> <a href="https://other.test/x">o</a> <a href="#top">t</a> <a href="mailto:x@acme.test">e</a>';

    expect(tech()->sameHostLinks($html, 'https://acme.test'))
        ->toBe(['https://acme.test/menu', 'https://acme.test/about']);
});

it('normalizes www aliases, protocol-relative and relative links, and strips fragments', function () {
    $html = <<<'HTML'
    <a href="https://www.example.com/blog/page#first">www</a>
    <a href="https://example.com/blog/page#second">same URL</a>
    <a href="//example.com/assets/file.pdf#download">protocol relative</a>
    <a href="next">relative path</a>
    <a href="../about#team">parent relative</a>
    <a href="#">placeholder</a>
    <a href="javascript:void(0)">script</a>
    <a href="mailto:test@example.com">email</a>
    HTML;

    expect(tech()->sameHostLinks($html, 'https://example.com/blog/page'))
        ->toBe([
            'https://www.example.com/blog/page',
            'https://example.com/assets/file.pdf',
            'https://example.com/blog/next',
            'https://example.com/about',
        ]);
});

it('returns a structured successful result for a 200 response', function () {
    Http::fake(['*' => Http::response('ok', 200)]);

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/ok');

    expect($result['status'])->toBe(200)
        ->and($result['error_type'])->toBeNull()
        ->and($result['attempts'])->toBe(1)
        ->and($result['final_url'])->toBe('https://8.8.8.8/ok');
});

it('follows redirects and reports the final URL and status', function () {
    Http::fake(function ($request) {
        return match (parse_url($request->url(), PHP_URL_PATH) ?: '/') {
            '/start' => Http::response('', 301, ['Location' => '/ok']),
            default => Http::response('ok', 200),
        };
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/start', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['error_type'])->toBeNull()
        ->and($result['final_url'])->toBe('https://8.8.8.8/ok')
        ->and($result['redirects'])->toBe(1);
});

it('detects a broken final URL after a redirect', function () {
    Http::fake(function ($request) {
        return parse_url($request->url(), PHP_URL_PATH) === '/start'
            ? Http::response('', 301, ['Location' => '/missing'])
            : Http::response('not found', 404);
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/start', 20, true, true);

    expect($result['status'])->toBe(404)
        ->and($result['error_type'])->toBe('http_error')
        ->and($result['final_url'])->toBe('https://8.8.8.8/missing');
});

it('shows a redirected 404 as a warning with its specific reason in the report', function () {
    Http::fake(function ($request) {
        return match (parse_url($request->url(), PHP_URL_PATH) ?: '/') {
            '/' => Http::response('<a href="/start">broken destination</a>', 200),
            '/robots.txt', '/sitemap.xml', '/sitemap_index.xml' => Http::response('', 404),
            '/start' => Http::response('', 301, ['Location' => '/missing']),
            '/missing' => Http::response('not found', 404),
            default => Http::response('', 404),
        };
    });

    $report = tech()->analyze('https://8.8.8.8');
    $linkCheck = collect($report['checks'])->firstWhere('id', 'broken_links');

    expect($linkCheck['status'])->toBe('warn')
        ->and($linkCheck['detail'])->toContain('404');
});

it('shows timeout duration and retry count in the report', function () {
    Http::fake(function ($request) {
        $path = parse_url($request->url(), PHP_URL_PATH) ?: '/';
        if ($path === '/slow') {
            throw new RuntimeException('cURL error 28: Operation timed out');
        }

        return match ($path) {
            '/' => Http::response('<a href="/slow">slow link</a>', 200),
            '/robots.txt', '/sitemap.xml', '/sitemap_index.xml' => Http::response('', 404),
            default => Http::response('', 404),
        };
    });

    $report = tech()->analyze('https://8.8.8.8');
    $linkCheck = collect($report['checks'])->firstWhere('id', 'broken_links');

    expect($linkCheck['status'])->toBe('warn')
        ->and($linkCheck['detail'])->toContain('timeout 20 dtk setelah 3 percobaan');
});

it('retries a timeout and succeeds on the next attempt', function () {
    $attempt = 0;
    Http::fake(function () use (&$attempt) {
        $attempt++;
        if ($attempt === 1) {
            throw new RuntimeException('cURL error 28: Operation timed out');
        }

        return Http::response('ok', 200);
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/retry', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['error_type'])->toBeNull()
        ->and($result['attempts'])->toBe(2);
});

it('returns timeout after three failed attempts', function () {
    Http::fake(function () {
        throw new RuntimeException('cURL error 28: Operation timed out');
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/slow', 20, true, true);

    expect($result['status'])->toBeNull()
        ->and($result['error_type'])->toBe('timeout')
        ->and($result['attempts'])->toBe(3);
});

it('classifies a DNS failure separately from an unsafe URL', function () {
    $result = (new SitePageFetcher())->rawGet('https://not-a-real-host.invalid/path', 20, true, true);

    expect($result['status'])->toBeNull()
        ->and($result['error_type'])->toBe('dns')
        ->and($result['attempts'])->toBe(3);
});

    it('marks a private-address URL as blocked without making a request', function () {
        $result = (new SitePageFetcher())->rawGet('http://127.0.0.1/private', 20, true, true);

        expect($result['status'])->toBeNull()
        ->and($result['error_type'])->toBe('blocked_unsafe_url')
        ->and($result['attempts'])->toBe(0);
    });

it('classifies 403 and 404 responses as HTTP errors', function (int $status) {
    Http::fake(['*' => Http::response('error', $status)]);

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/error-' . $status, 20, true, true);

    expect($result['status'])->toBe($status)
        ->and($result['error_type'])->toBe('http_error');
})->with([403, 404]);

it('retries HTTP 429 and succeeds', function () {
    $attempt = 0;
    Http::fake(function () use (&$attempt) {
        $attempt++;

        return $attempt === 1
            ? Http::response('rate limited', 429)
            : Http::response('ok', 200);
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/rate-limit', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['error_type'])->toBeNull()
        ->and($result['attempts'])->toBe(2);
});

it('retries HTTP 5xx and succeeds', function () {
    $attempt = 0;
    Http::fake(function () use (&$attempt) {
        $attempt++;

        return $attempt === 1
            ? Http::response('temporarily unavailable', 503)
            : Http::response('ok', 200);
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/server-error', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['attempts'])->toBe(2);
});

it('retries connection errors', function () {
    $attempt = 0;
    Http::fake(function () use (&$attempt) {
        $attempt++;
        if ($attempt === 1) {
            throw new RuntimeException('Connection refused');
        }

        return Http::response('ok', 200);
    });

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/connection', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['attempts'])->toBe(2);
});

it('accepts a PDF response with HTTP 200', function () {
    Http::fake(['*' => Http::response('%PDF-1.7', 200, ['Content-Type' => 'application/pdf'])]);

    $result = (new SitePageFetcher())->rawGet('https://8.8.8.8/document.pdf', 20, true, true);

    expect($result['status'])->toBe(200)
        ->and($result['error_type'])->toBeNull();
});

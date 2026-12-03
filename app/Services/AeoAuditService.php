<?php

namespace App\Services;

/** Deterministic Answer Engine Optimization readiness checks for key pages. */
class AeoAuditService
{
    private const MAX_PAGES = 3;

    public function __construct(private SitePageFetcher $fetcher)
    {
    }

    /**
     * @param list<string> $extraUrls
     * @return array{checked_at:string,pages:list<array<string,mixed>>,summary:array<string,mixed>,recommendation:string}
     */
    public function analyze(string $baseUrl, array $extraUrls = []): array
    {
        $pages = [];

        foreach ($this->fetcher->pages($baseUrl, $extraUrls, self::MAX_PAGES) as $url) {
            $html = $this->fetcher->html($url);
            $pages[] = $html === null
                ? ['url' => $url, 'status' => 'error', 'score' => null, 'checks' => [], 'issues' => ['Halaman tidak bisa diambil.']]
                : $this->analyzeHtml($html, $url);
        }

        $ok = array_values(array_filter($pages, fn ($page) => $page['status'] === 'ok'));
        $scores = array_column($ok, 'score');

        return [
            'schema_version' => 2,
            'checked_at' => now()->toDateTimeString(),
            'pages' => $pages,
            'summary' => [
                'pages_checked' => count($ok),
                'avg_score' => $scores === [] ? null : (int) round(array_sum($scores) / count($scores)),
                'pages_with_issues' => count(array_filter($ok, fn ($page) => $page['issues'] !== [])),
            ],
            'recommendation' => $this->recommendation($ok),
        ];
    }

    /** Analyze the answer-readiness signals in one HTML document. */
    public function analyzeHtml(string $html, string $url): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors(false);
        $xpath = new \DOMXPath($dom);

        $questionHeadings = [];
        foreach ($xpath->query('//h1|//h2|//h3|//h4') as $heading) {
            $text = trim($heading->textContent);
            if ($this->isQuestion($text)) {
                $questionHeadings[] = $heading;
            }
        }

        $answerableQuestions = 0;
        foreach ($questionHeadings as $heading) {
            $answerText = $this->findDirectAnswer($heading);
            if ($answerText !== null
                && mb_strlen($answerText) >= 20
                && mb_strlen($answerText) <= 700) {
                $answerableQuestions++;
            }
        }

        $jsonLd = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $decoded = json_decode(trim($script->textContent), true);
            if (is_array($decoded)) {
                $jsonLd[] = $decoded;
            }
        }
        $schemaTypes = $this->schemaTypes($jsonLd);
        $bodyText = $xpath->query('//body')->item(0)?->textContent ?? '';
        $hasFaq = (bool) preg_match('/\b(faq|frequently asked questions|pertanyaan yang sering|tanya jawab)\b/i', $bodyText)
            || $xpath->query('//details[summary] | //dt[following-sibling::dd]')->length > 0
            || ($answerableQuestions > 0 && count($questionHeadings) >= 2);
        $sourceEvidence = $this->sourceEvidence($xpath, $url);
        $hasSources = $sourceEvidence['found'];
        $hasFreshness = $xpath->query('//time[@datetime]')->length > 0
            || $xpath->query('//meta[@property="article:modified_time" or @property="article:published_time"]')->length > 0
            || (bool) array_intersect(['dateModified', 'datePublished'], $this->schemaProperties($jsonLd));

        $checks = [
            $this->check('question_headings', 'Heading berbentuk pertanyaan', count($questionHeadings) >= 1, count($questionHeadings) . ' heading pertanyaan terdeteksi.', 10),
            $this->check('direct_answers', 'Jawaban langsung', $answerableQuestions > 0 && $answerableQuestions >= (int) ceil(count($questionHeadings) / 2), $answerableQuestions . ' pertanyaan memiliki jawaban ringkas setelah heading.', 35),
            $this->check('faq_content', 'Konten FAQ', $hasFaq, $hasFaq ? 'Konten FAQ/tanya-jawab terdeteksi.' : 'Konten FAQ/tanya-jawab tidak terdeteksi.', 15),
            // Helpful structured data, but not a prerequisite: answer engines
            // can read clear page content without FAQ JSON-LD.
            $this->check('faq_schema', 'Schema FAQ / Q&A', (bool) array_intersect(['FAQPage', 'QAPage', 'Question'], $schemaTypes), 'Schema terdeteksi: ' . (implode(', ', $schemaTypes) ?: 'tidak ada') . '.', 5),
            $this->check('source_evidence', 'Sumber/fakta yang dapat diverifikasi', $hasSources, $hasSources
                ? (($sourceEvidence['domains'] === [] ? 'Penanda sitasi ditemukan.' : 'Domain sumber terdeteksi: ' . implode(', ', $sourceEvidence['domains']))
                    . ($sourceEvidence['legacy_marker'] ? ' Penanda sitasi eksplisit juga ditemukan.' : ''))
                : 'Sumber eksternal atau sitasi eksplisit tidak terdeteksi.', 20),
            $this->check('content_freshness', 'Tanggal publikasi/pembaruan', $hasFreshness, $hasFreshness ? 'Metadata tanggal konten ditemukan.' : 'Tanggal publikasi/pembaruan tidak terdeteksi.', 15),
        ];

        $score = array_sum(array_map(fn ($check) => $check['status'] === 'pass' ? $check['weight'] : 0, $checks));
        $issues = array_values(array_map(
            fn ($check) => $check['label'] . ': ' . $check['detail'],
            array_filter($checks, fn ($check) => $check['status'] !== 'pass')
        ));

        return [
            'url' => $url,
            'status' => 'ok',
            'score' => (int) round($score),
            'checks' => $checks,
            'issues' => $issues,
        ];
    }

    private function isQuestion(string $heading): bool
    {
        return str_contains($heading, '?')
            || preg_match('/^(apa|bagaimana|mengapa|kenapa|kapan|di mana|dimana|siapa|berapa|what|how|why|when|where|who)\b/i', $heading) === 1;
    }

    /** Find nearby answer text, checking the heading and up to three ancestors. */
    private function findDirectAnswer(\DOMElement $heading): ?string
    {
        $current = $heading;
        for ($level = 0; $level <= 3; $level++) {
            for ($sibling = $current->nextSibling; $sibling !== null; $sibling = $sibling->nextSibling) {
                if (!$sibling instanceof \DOMElement) {
                    continue;
                }
                if ($this->isHeading($sibling)) {
                    return null;
                }

                $hitHeading = false;
                $text = trim($this->visibleTextBeforeHeading($sibling, $hitHeading));
                if ($text !== '') {
                    return $text;
                }
                if ($hitHeading) {
                    return null;
                }
            }

            if ($level === 3 || !$current->parentNode instanceof \DOMElement) {
                break;
            }
            $current = $current->parentNode;
        }

        return null;
    }

    private function isHeading(\DOMElement $element): bool
    {
        return in_array(strtolower($element->tagName), ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true);
    }

    /** Collect readable text while excluding controls/icons and stopping at the next heading. */
    private function visibleTextBeforeHeading(\DOMNode $node, bool &$hitHeading): string
    {
        if ($node instanceof \DOMElement) {
            if ($this->isHeading($node)) {
                $hitHeading = true;
                return '';
            }
            $tag = strtolower($node->tagName);
            $role = strtolower($node->getAttribute('role'));
            if (in_array($tag, ['button', 'svg', 'script', 'style', 'noscript', 'i'], true)
                || $role === 'button'
                || strtolower($node->getAttribute('aria-hidden')) === 'true'
                || preg_match('/(?:^|\s)(?:icon|fa-|bi-|material-icons)(?:\S*)?(?:\s|$)/i', $node->getAttribute('class'))
                || preg_match('/(?:^|[\s_-])(?:btn|button|cta)(?:$|[\s_-])/i', $node->getAttribute('class'))) {
                return '';
            }
        }

        if ($node instanceof \DOMText) {
            return $node->nodeValue ?? '';
        }

        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= $this->visibleTextBeforeHeading($child, $hitHeading);
            if ($hitHeading) {
                break;
            }
        }

        return $text;
    }

    /** @return array{found:bool,domains:list<string>,legacy_marker:bool} */
    private function sourceEvidence(\DOMXPath $xpath, string $url): array
    {
        $siteHost = $this->normalizedHost((string) parse_url($url, PHP_URL_HOST));
        $domains = [];
        $found = false;

        foreach ($xpath->query('//a[@href]') as $link) {
            if (!$link instanceof \DOMElement || $this->isExcludedSourceLink($link)) {
                continue;
            }

            $href = trim($link->getAttribute('href'));
            $host = $this->normalizedHost((string) parse_url($href, PHP_URL_HOST));
            if ($host === '' || $host === $siteHost || $this->isExcludedSourceDomain($host, $href)) {
                continue;
            }

            $label = trim($link->textContent . ' ' . $link->getAttribute('aria-label'));
            $isCitation = preg_match('/\b(sumber|referensi|source|citation|reference|bibliography)\b/i', $label) === 1
                || preg_match('/^\[?\d{1,3}\]?$/', $label) === 1
                || strtolower($link->getAttribute('rel')) === 'citation';
            $inLegacyArea = $this->hasAncestorTag($link, ['main', 'article']);
            $inContentText = $this->isInMainContentText($link);

            if (($inLegacyArea && $isCitation) || $inContentText) {
                $found = true;
                $domains[] = $host;
            }
        }

        // Keep the previous explicit citation signals, including non-link <cite> elements.
        $legacyMarker = $xpath->query('//cite')->length > 0;
        foreach ($xpath->query('//*[@rel]') as $node) {
            if ($node instanceof \DOMElement
                && in_array('citation', preg_split('/\s+/', strtolower(trim($node->getAttribute('rel'))) ?: '') ?: [], true)) {
                if (strtolower($node->tagName) === 'a' && $this->isExcludedSourceLink($node)) {
                    continue;
                }
                $legacyMarker = true;
                break;
            }
        }
        $found = $found || $legacyMarker;

        $domains = array_values(array_unique($domains));
        sort($domains);

        return ['found' => $found, 'domains' => $domains, 'legacy_marker' => $legacyMarker];
    }

    private function normalizedHost(string $host): string
    {
        return preg_replace('/^www\./i', '', strtolower(rtrim($host, '.'))) ?? strtolower($host);
    }

    private function hasAncestorTag(\DOMNode $node, array $tags): bool
    {
        for ($parent = $node->parentNode; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
            if (in_array(strtolower($parent->tagName), $tags, true)) {
                return true;
            }
        }

        return false;
    }

    private function isInMainContentText(\DOMElement $link): bool
    {
        $hasTextBlock = false;
        $hasContentRoot = false;
        $textTags = ['p', 'li', 'td', 'blockquote', 'figcaption'];

        for ($parent = $link; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
            $tag = strtolower($parent->tagName);
            $classes = strtolower($parent->getAttribute('class'));
            $id = strtolower($parent->getAttribute('id'));
            if (in_array($tag, ['header', 'nav', 'footer', 'button'], true)
                || strtolower($parent->getAttribute('role')) === 'button'
                || preg_match('/(?:^|[\s_-])(?:btn|button|cta)(?:$|[\s_-])/', $classes)) {
                return false;
            }
            if (in_array($tag, $textTags, true)) {
                $hasTextBlock = true;
            }
            if (in_array($tag, ['main', 'article'], true)
                || strtolower($parent->getAttribute('role')) === 'main'
                || preg_match('/(?:^|[-_\s])(?:main|entry|post|article)?[-_\s]?content(?:$|[-_\s])/', $classes . ' ' . $id)) {
                $hasContentRoot = true;
            }
        }

        return $hasTextBlock && $hasContentRoot;
    }

    private function isExcludedSourceLink(\DOMElement $link): bool
    {
        $label = trim($link->textContent . ' ' . $link->getAttribute('aria-label'));
        if (preg_match('/\b(?:buy tickets?|book now|reserve|tickets?|beli tiket|pesan tiket)\b/i', $label)) {
            return true;
        }

        $href = trim($link->getAttribute('href'));
        $host = $this->normalizedHost((string) parse_url($href, PHP_URL_HOST));
        if ($host !== '' && $this->isExcludedSourceDomain($host, $href)) {
            return true;
        }

        for ($parent = $link; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
            if (in_array(strtolower($parent->tagName), ['header', 'nav', 'footer', 'button'], true)
                || strtolower($parent->getAttribute('role')) === 'button'
                || preg_match('/(?:^|[\s_-])(?:btn|button|cta)(?:$|[\s_-])/i', $parent->getAttribute('class'))) {
                return true;
            }
        }

        return false;
    }

    private function isExcludedSourceDomain(string $host, string $href): bool
    {
        $excluded = [
            'facebook.com', 'instagram.com', 'x.com', 'twitter.com', 'tiktok.com',
            'youtube.com', 'youtu.be', 'linkedin.com', 'wa.me', 'whatsapp.com',
            'globaltix.com', 'tiket.com', 'traveloka.com', 'klook.com',
            'booking.com', 'maps.app.goo.gl', 'maps.google.com',
        ];
        foreach ($excluded as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }

        return ($host === 'google.com' || str_ends_with($host, '.google.com'))
            && str_starts_with(strtolower((string) parse_url($href, PHP_URL_PATH)), '/maps');
    }

    private function schemaTypes(array $data): array
    {
        $types = [];
        $walk = function (mixed $node) use (&$walk, &$types): void {
            if (!is_array($node)) {
                return;
            }
            foreach ((array) ($node['@type'] ?? []) as $type) {
                if (is_string($type)) {
                    $types[] = basename(str_replace(['#', '/'], '/', $type));
                }
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        $walk($data);

        return array_values(array_unique($types));
    }

    private function schemaProperties(array $data): array
    {
        $properties = [];
        $walk = function (mixed $node) use (&$walk, &$properties): void {
            if (!is_array($node)) {
                return;
            }
            foreach (['dateModified', 'datePublished'] as $property) {
                if (isset($node[$property])) {
                    $properties[] = $property;
                }
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        $walk($data);

        return $properties;
    }

    private function check(string $id, string $label, bool $passed, string $detail, int $weight): array
    {
        return ['id' => $id, 'label' => $label, 'status' => $passed ? 'pass' : 'warn', 'detail' => $detail, 'weight' => $weight];
    }

    private function recommendation(array $pages): string
    {
        if ($pages === []) {
            return 'Belum ada halaman yang berhasil diperiksa untuk kesiapan Answer Engine.';
        }

        $issues = [];
        foreach ($pages as $page) {
            foreach ($page['issues'] as $issue) {
                $label = explode(':', $issue, 2)[0];
                $issues[$label] = true;
            }
        }

        return $issues === []
            ? 'Halaman yang diperiksa memiliki sinyal dasar konten yang siap menjawab pertanyaan.'
            : 'Prioritaskan perbaikan AEO berikut: ' . implode(', ', array_slice(array_keys($issues), 0, 4)) . '.';
    }
}
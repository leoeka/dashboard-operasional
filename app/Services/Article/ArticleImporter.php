<?php

namespace App\Services\Article;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;

/**
 * Mengambil artikel yang sudah terbit dari URL-nya: judul, meta, slug, dan isi.
 */
class ArticleImporter
{
    private const UA = 'Mozilla/5.0 (compatible; DashboardOperasionalBot/1.0; +internal-article-check)';

    /** Kandidat pembungkus isi artikel, dari yang paling spesifik. */
    private const CONTENT_SELECTORS = [
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' entry-content ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' post-content ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' article-content ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' elementor-widget-theme-post-content ')]",
        '//article',
        '//main',
        '//body',
    ];

    public function __construct(private PublicUrlGuard $guard, private HtmlSanitizer $sanitizer)
    {
    }

    /**
     * @return array{title:string, meta_title:string, meta_description:string, slug:string, website:string, source_url:string, content_html:string}
     *
     * @throws \RuntimeException dengan pesan yang bisa dibaca tim
     */
    public function fromUrl(string $url): array
    {
        $url = trim($url);
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL) || !$this->guard->isSafe($url)) {
            throw new \RuntimeException('Alamat URL tidak valid atau tidak bisa dihubungi.');
        }

        try {
            $response = Http::timeout(20)->withHeaders(['User-Agent' => self::UA])->get($url);
        } catch (\Throwable) {
            throw new \RuntimeException('Halaman tidak bisa dibuka (timeout atau koneksi gagal).');
        }

        if (!$response->successful()) {
            throw new \RuntimeException("Halaman tidak bisa dibuka (HTTP {$response->status()}).");
        }

        return $this->fromHtml((string) $response->body(), $url);
    }

    public function fromHtml(string $html, string $url): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?>' . mb_substr($html, 0, 3 * 1024 * 1024), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $text = fn (string $query) => trim((string) ($xpath->query($query)->item(0)?->textContent ?? ''));
        $attr = fn (string $query, string $name) => trim((string) (($node = $xpath->query($query)->item(0)) instanceof DOMElement ? $node->getAttribute($name) : ''));

        $metaTitle = $text('//title');
        $metaDescription = $attr("//meta[@name='description']", 'content') ?: $attr("//meta[@property='og:description']", 'content');
        $h1 = $text('//h1');

        // Buang bagian halaman yang bukan isi artikel sebelum mengambil konten.
        foreach (['//header', '//footer', '//nav', '//aside', '//script', '//style', '//form',
            "//*[contains(@class, 'sidebar')]", "//*[contains(@class, 'comments')]", "//*[contains(@class, 'related')]", "//*[contains(@class, 'share')]"] as $query) {
            foreach (iterator_to_array($xpath->query($query)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $content = '';
        foreach (self::CONTENT_SELECTORS as $query) {
            $node = $xpath->query($query)->item(0);
            if ($node && TextTools::wordCount($node->textContent) >= 50) {
                foreach ($node->childNodes as $child) {
                    $content .= $dom->saveHTML($child);
                }
                break;
            }
        }

        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));

        return [
            'title' => html_entity_decode($h1 !== '' ? $h1 : $metaTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'meta_title' => html_entity_decode($metaTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'meta_description' => html_entity_decode($metaDescription, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'slug' => $path === '' ? '' : basename($path),
            'website' => (string) $host,
            'source_url' => $url,
            'content_html' => $this->sanitizer->clean($content),
        ];
    }
}

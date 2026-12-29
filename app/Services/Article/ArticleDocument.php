<?php

namespace App\Services\Article;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Isi artikel yang sudah diurai: heading, paragraf, link, gambar, dan teks polos.
 * Dibuat dari HTML yang sudah dibersihkan HtmlSanitizer.
 */
class ArticleDocument
{
    /** @var list<array{level:int, text:string}> */
    public array $headings = [];

    /** @var list<string> */
    public array $paragraphs = [];

    /** @var list<array{href:string, text:string, rel:string}> */
    public array $links = [];

    /** @var list<array{src:string, alt:?string}> */
    public array $images = [];

    /** @var list<array{type:string, text:string}> blok berurutan untuk perbandingan versi */
    public array $blocks = [];

    public string $text = '';

    public static function fromHtml(string $html): self
    {
        $doc = new self();
        $html = trim($html);
        if ($html === '') {
            return $doc;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);

        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6|//p|//li|//blockquote|//td|//th|//figcaption') as $node) {
            /** @var DOMElement $node */
            $tag = strtolower($node->tagName);
            $text = self::clean($node->textContent);

            if (preg_match('/^h([1-6])$/', $tag, $m)) {
                $doc->headings[] = ['level' => (int) $m[1], 'text' => $text];
                $doc->blocks[] = ['type' => $tag, 'text' => $text];
                continue;
            }

            // Hindari menghitung dua kali: <p> di dalam <li>/<blockquote>/<td> ikut induknya.
            if ($tag === 'p' && $node->parentNode instanceof DOMElement
                && in_array(strtolower($node->parentNode->tagName), ['li', 'blockquote', 'td', 'th'], true)) {
                continue;
            }

            if ($text === '') {
                continue;
            }

            if ($tag === 'p') {
                $doc->paragraphs[] = $text;
            }
            $doc->blocks[] = ['type' => $tag, 'text' => $text];
        }

        foreach ($xpath->query('//a[@href]') as $node) {
            /** @var DOMElement $node */
            $doc->links[] = [
                'href' => trim($node->getAttribute('href')),
                'text' => self::clean($node->textContent),
                'rel' => strtolower(trim($node->getAttribute('rel'))),
            ];
        }

        foreach ($xpath->query('//img') as $node) {
            /** @var DOMElement $node */
            $doc->images[] = [
                'src' => trim($node->getAttribute('src')),
                'alt' => $node->hasAttribute('alt') ? trim($node->getAttribute('alt')) : null,
            ];
        }

        // Teks penuh: tiap blok dipisah titik-spasi agar kalimat tidak menyambung antar heading.
        $root = $dom->getElementById('__root');
        $doc->text = $root ? self::clean(self::blockText($root)) : '';

        return $doc;
    }

    public function wordCount(): int
    {
        return TextTools::wordCount($this->text);
    }

    /** Paragraf pembuka: paragraf pertama, atau 100 kata pertama bila tidak ada tag <p>. */
    public function intro(): string
    {
        $first = $this->paragraphs[0] ?? '';
        if ($first !== '') {
            return $first;
        }

        return implode(' ', array_slice(TextTools::words($this->text), 0, 100));
    }

    /** @return list<string> */
    public function headingTexts(?int $level = null): array
    {
        return collect($this->headings)
            ->when($level !== null, fn ($c) => $c->where('level', $level))
            ->pluck('text')
            ->values()
            ->all();
    }

    private static function blockText(\DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $out .= $child->textContent;
                continue;
            }
            if ($child instanceof DOMElement) {
                $isBlock = in_array(strtolower($child->tagName), ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'li', 'blockquote', 'tr', 'figcaption', 'br', 'div'], true);
                $inner = self::blockText($child);
                $out .= $isBlock ? ' ' . rtrim($inner) . self::terminator($inner) . ' ' : $inner;
            }
        }

        return $out;
    }

    /** Tambah titik pada blok tanpa tanda akhir, supaya heading jadi kalimat tersendiri. */
    private static function terminator(string $text): string
    {
        $text = rtrim($text);

        return ($text === '' || preg_match('/[.!?:;]$/u', $text)) ? '' : '.';
    }

    private static function clean(string $text): string
    {
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}

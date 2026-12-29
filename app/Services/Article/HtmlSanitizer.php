<?php

namespace App\Services\Article;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Membersihkan HTML artikel sebelum disimpan atau ditampilkan.
 *
 * Hanya tag struktur artikel yang dipertahankan (heading, paragraf, list, link,
 * gambar, tabel). Script, style, iframe, atribut on*, style inline, dan link
 * javascript: dibuang. Tag lain dibuka (isinya tetap ada). Dengan begitu konten
 * yang ditempel dari Google Docs, Word, atau diambil dari URL aman dirender.
 */
class HtmlSanitizer
{
    private const ALLOWED = [
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'p' => [], 'br' => [], 'hr' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'blockquote' => [], 'code' => [], 'pre' => [], 'sup' => [], 'sub' => [],
        'a' => ['href', 'title', 'rel', 'target'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** Tag yang dibuang bersama seluruh isinya. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'form', 'input', 'button', 'select', 'textarea', 'head', 'title', 'meta', 'link'];

    public function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        if (!$this->looksLikeHtml($html)) {
            return $this->fromPlainText($html);
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root');
        if (!$root) {
            return '';
        }

        $this->cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        // Rapikan baris kosong berlebih dan paragraf kosong sisa tempelan.
        $out = preg_replace('/<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>/iu', '', (string) $out);

        return trim((string) $out);
    }

    public function looksLikeHtml(string $text): bool
    {
        return (bool) preg_match('/<\s*(p|h[1-6]|div|ul|ol|li|br|a|strong|em|span|table|img|article|section|body)\b/i', $text);
    }

    /**
     * Teks biasa: baris kosong memisahkan paragraf; "# ", "## ", "### " jadi heading;
     * baris berawalan "- " atau "* " jadi daftar.
     */
    public function fromPlainText(string $text): string
    {
        $blocks = preg_split('/\R{2,}/u', str_replace("\r", '', trim($text)));
        $html = [];

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            if ($lines === []) {
                continue;
            }

            if (count($lines) === 1 && preg_match('/^(#{1,6})\s+(.+)$/u', $lines[0], $m)) {
                $level = strlen($m[1]);
                $html[] = "<h{$level}>" . e($m[2]) . "</h{$level}>";
                continue;
            }

            if (collect($lines)->every(fn ($l) => (bool) preg_match('/^[-*•]\s+/u', $l))) {
                $items = array_map(fn ($l) => '<li>' . e(preg_replace('/^[-*•]\s+/u', '', $l)) . '</li>', $lines);
                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // Heading di baris pertama diikuti paragraf.
            if (preg_match('/^(#{1,6})\s+(.+)$/u', $lines[0], $m)) {
                $level = strlen($m[1]);
                $html[] = "<h{$level}>" . e($m[2]) . "</h{$level}>";
                array_shift($lines);
            }

            if ($lines !== []) {
                $html[] = '<p>' . implode('<br>', array_map(fn ($l) => e($l), $lines)) . '</p>';
            }
        }

        return implode("\n", $html);
    }

    private function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            $this->cleanChildren($child);

            if (!array_key_exists($tag, self::ALLOWED)) {
                // Buka tag: pindahkan isinya ke tempat tag itu, lalu buang tag-nya.
                // Div/section/article dijadikan pemisah baris agar teks tidak menempel.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                if (in_array($tag, ['div', 'section', 'article', 'main', 'header', 'footer', 'aside'], true)) {
                    $node->insertBefore($node->ownerDocument->createTextNode("\n"), $child);
                }
                $node->removeChild($child);
                continue;
            }

            $this->cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    private function cleanAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            if (!in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);
                continue;
            }

            if (in_array($name, ['href', 'src'], true)) {
                $value = trim(html_entity_decode($attribute->value, ENT_QUOTES | ENT_HTML5));
                $compact = strtolower(preg_replace('/[\x00-\x20]+/', '', $value));
                $isSafe = !preg_match('/^(javascript|vbscript|data):/', $compact)
                    || ($name === 'src' && str_starts_with($compact, 'data:image/') && !str_starts_with($compact, 'data:image/svg'));
                if (!$isSafe) {
                    $element->removeAttribute($attribute->name);
                }
            }
        }

        if ($element->tagName === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', trim($element->getAttribute('rel') . ' noopener'));
        }
    }
}

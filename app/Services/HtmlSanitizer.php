<?php

namespace App\Services;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li', 'h2', 'h3', 'blockquote',
    ];

    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'template', 'noscript', 'form', 'input', 'button', 'textarea',
    ];

    /**
     * Membersihkan HTML materi. Hanya elemen format teks yang diizinkan;
     * seluruh atribut dihapus sehingga handler on* dan URL javascript tidak lolos.
     */
    public function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        // Jika ekstensi DOM tidak aktif, tampilkan teks polos yang sudah di-escape.
        // Ini tetap aman dari XSS, walaupun format tebal/daftar tidak dipertahankan.
        if (! class_exists(DOMDocument::class)) {
            $withoutActiveContent = preg_replace(
                '~<(script|style|iframe|object|svg|math)\b[^>]*>.*?</\1\s*>~isu',
                '',
                $html
            ) ?? $html;
            $withLineBreaks = preg_replace('~</(p|h2|h3|li|blockquote)>\s*~i', "\n", $withoutActiveContent) ?? $withoutActiveContent;

            return nl2br(htmlspecialchars(strip_tags($withLineBreaks), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="mm-content-root">'
            . $html
            . '</div></body></html>';

        $loaded = $document->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return e($html);
        }

        $root = (new DOMXPath($document))->query('//*[@id="mm-content-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            return e($html);
        }

        $this->sanitizeChildren($root);

        $result = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $result .= $document->saveHTML($child);
        }

        return trim($result);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $parent->removeChild($child);
                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeChildren($child);

            if (in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->attributes->length > 0) {
                    $child->removeAttributeNode($child->attributes->item(0));
                }

                continue;
            }

            // Tag tidak dikenal dibuka (unwrap), isi teks yang aman tetap dipertahankan.
            while ($child->firstChild) {
                $parent->insertBefore($child->firstChild, $child);
            }

            $parent->removeChild($child);
        }
    }
}

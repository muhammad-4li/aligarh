<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Keeps the formatting of a document written in the editor (paragraphs, tables, bold, alignment,
 * inline styles) and drops everything that could run code: scripts, event attributes,
 * javascript: links, iframes, forms. Used for certificates, which are shown and printed as HTML.
 */
class SafeHtml
{
    private const TAGS = [
        'p', 'br', 'span', 'div', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'hr', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col', 'img', 'a', 'font', 'center',
    ];

    private const ATTRIBUTES = [
        'style', 'align', 'valign', 'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'width', 'height',
        'src', 'alt', 'href', 'title', 'class', 'size', 'face', 'color', 'dir',
    ];

    /** Tags removed together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript'];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="safe-html-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('safe-html-root');
        if (! $root) {
            return '';
        }
        self::cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP, true)) {
                    $node->removeChild($child);
                    continue;
                }
                self::cleanChildren($child);
                if (! in_array($tag, self::TAGS, true)) {
                    // Unknown tag: keep its text and children, drop the tag.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                self::cleanAttributes($child);
            } elseif ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim($attribute->value);

            $keep = in_array($name, self::ATTRIBUTES, true);
            if ($keep && in_array($name, ['href', 'src'], true)) {
                $keep = (bool) preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $value)
                    || ($name === 'src' && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $value));
            }
            if ($keep && $name === 'style') {
                $keep = ! preg_match('/expression\s*\(|url\s*\(|javascript:|behavior\s*:|@import/i', $value);
            }

            if (! $keep) {
                $element->removeAttribute($attribute->name);
            }
        }
    }
}

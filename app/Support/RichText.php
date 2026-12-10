<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class RichText
{
    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p' => [],
        'br' => [],
        'div' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'blockquote' => [],
        'h2' => [],
        'h3' => [],
        'a' => ['href'],
        'table' => [],
        'thead' => [],
        'tbody' => [],
        'tr' => [],
        'th' => [],
        'td' => [],
    ];

    /**
     * @var list<string>
     */
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        if (! preg_match('/<[a-z!\/]/i', $html)) {
            return '<p>'.e($html).'</p>';
        }

        $source = new DOMDocument();
        $source->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $source->getElementsByTagName('body')->item(0);

        if (! $body instanceof DOMElement) {
            return '';
        }

        $clean = new DOMDocument();
        $root = $clean->createElement('div');
        $clean->appendChild($root);
        self::copyChildren($body, $clean, $root);

        $result = '';

        foreach ($root->childNodes as $child) {
            $result .= self::decode($clean->saveHTML($child));
        }

        $result = trim($result);

        return self::plain($result) === '' ? '' : $result;
    }

    private static function decode(string $html): string
    {
        return preg_replace_callback('/&#(x[0-9a-f]+|\d+);/i', function (array $match): string {
            $code = str_starts_with(strtolower($match[1]), 'x')
                ? hexdec(substr($match[1], 1))
                : (int) $match[1];

            if ($code < 128) {
                return $match[0];
            }

            $character = mb_chr($code, 'UTF-8');

            return $character === false ? $match[0] : $character;
        }, $html) ?? $html;
    }

    public static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00a0}", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private static function copyChildren(DOMNode $from, DOMDocument $document, DOMNode $into): void
    {
        foreach ($from->childNodes as $child) {
            if ($child instanceof DOMElement) {
                self::copyElement($child, $document, $into);

                continue;
            }

            if ($child->nodeType === XML_TEXT_NODE) {
                $into->appendChild($document->createTextNode($child->nodeValue ?? ''));
            }
        }
    }

    private static function copyElement(DOMElement $element, DOMDocument $document, DOMNode $into): void
    {
        $tag = strtolower($element->tagName);

        if (in_array($tag, self::DROPPED, true)) {
            return;
        }

        if (! isset(self::ALLOWED[$tag])) {
            self::copyChildren($element, $document, $into);

            return;
        }

        $copy = $document->createElement($tag);

        foreach (self::ALLOWED[$tag] as $attribute) {
            if (! $element->hasAttribute($attribute)) {
                continue;
            }

            $value = self::attribute($attribute, $element->getAttribute($attribute));

            if ($value !== null) {
                $copy->setAttribute($attribute, $value);
            }
        }

        $into->appendChild($copy);
        self::copyChildren($element, $document, $copy);
    }

    private static function attribute(string $name, string $value): ?string
    {
        if ($name !== 'href') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^(https?:|mailto:)/i', $value) !== 1) {
            return null;
        }

        return $value;
    }
}

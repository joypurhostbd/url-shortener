<?php

declare(strict_types=1);

namespace Modules\Appearance\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

final class SafeHtmlSanitizer
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'div', 'span', 'p', 'a', 'strong', 'em', 'b', 'i', 'small',
        'img', 'br', 'hr', 'ul', 'ol', 'li',
    ];

    /** @var list<string> */
    private const GLOBAL_ALLOWED_ATTRS = ['class', 'title'];

    /** @var array<string, list<string>> */
    private const TAG_ALLOWED_ATTRS = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
    ];

    /**
     * Sanitize header/footer/ad HTML snippets per ADR-0005 using a strict DOM allowlist:
     * strips Blade/PHP directives, unsafe tags, inline event handlers, and unsafe URI schemes.
     */
    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Strip PHP and Blade directives before DOM parsing
        $clean = str_ireplace(
            ['<?php', '<?=', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'],
            '',
            $html,
        );

        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$clean.'</body></html>';
            $dom->loadHTML($wrapped, LIBXML_NOERROR | LIBXML_NOWARNING);

            $body = $dom->getElementsByTagName('body')->item(0);
            if (! $body instanceof DOMElement) {
                return '';
            }

            $this->sanitizeChildren($body);

            $output = '';
            foreach ($body->childNodes as $child) {
                $saved = $dom->saveHTML($child);
                if (is_string($saved)) {
                    $output .= $saved;
                }
            }

            return trim($output);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $parent->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);

            // Drop dangerous container elements along with all children
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'template', 'noscript'], true)) {
                $parent->removeChild($child);

                continue;
            }

            // Unwrap disallowed non-dangerous tags while keeping sanitized inner text/children
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->sanitizeChildren($child);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
            $this->sanitizeChildren($child);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            self::GLOBAL_ALLOWED_ATTRS,
            self::TAG_ALLOWED_ATTRS[$tag] ?? [],
        );

        $toRemove = [];
        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->name);

            if (! in_array($name, $allowed, true)) {
                $toRemove[] = $attribute->name;

                continue;
            }

            if ($name === 'href' || $name === 'src') {
                if (! $this->isSafeUrl($attribute->value)) {
                    $element->setAttribute($attribute->name, '#');
                }
            }

            if ($name === 'target' && ! in_array($attribute->value, ['_blank', '_self'], true)) {
                $toRemove[] = $attribute->name;
            }
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeUrl(string $url): bool
    {
        // Strip ASCII control chars & whitespace that browsers ignore inside schemes
        $normalized = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $url));

        if ($normalized === '' || str_starts_with($normalized, '#') || str_starts_with($normalized, '/')) {
            return ! str_starts_with($normalized, '//');
        }

        return str_starts_with($normalized, 'https://') || str_starts_with($normalized, 'http://');
    }
}

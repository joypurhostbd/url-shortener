<?php

declare(strict_types=1);

namespace Modules\Appearance\Services;

final class SafeHtmlSanitizer
{
    /**
     * Sanitize header/footer/ad HTML snippets per ADR-0005: strip dangerous tags,
     * Blade/PHP directives, inline event handlers (on*), and javascript: URIs.
     */
    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Remove PHP and Blade syntax completely
        $clean = str_ireplace(['<?php', '<?=', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $html);

        // Remove script, style, iframe, object, embed, form tags with contents
        $clean = (string) preg_replace('#<(script|style|iframe|object|embed|form|svg)\b[^>]*>.*?</\1>#is', '', $clean);

        // Allow only safe presentation tags
        $clean = strip_tags($clean, '<div><span><p><a><strong><em><b><i><small><img><br><hr><ul><ol><li>');

        // Remove inline event handlers (onclick=, onload=, onerror=, etc.)
        $clean = (string) preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        // Neutralize javascript: or data: URIs in href/src
        $clean = (string) preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1=$2#$2', $clean);

        return trim($clean);
    }
}

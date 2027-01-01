<?php

declare(strict_types=1);

namespace Modules\Appearance\Services;

final class ThemeCssSanitizer
{
    /**
     * Sanitize custom CSS per ADR-0005: strip tags, Blade/PHP tokens, @import,
     * expression(), behavior:, and javascript: URLs.
     */
    public function sanitize(?string $css): string
    {
        if ($css === null || trim($css) === '') {
            return '';
        }

        $clean = str_ireplace(['</style>', '<style', '<script', '<?php', '<?=', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $css);
        $clean = (string) preg_replace('/@import\b[^;]*;?/i', '', $clean);
        $clean = (string) preg_replace('/expression\s*\([^)]*\)/i', '', $clean);
        $clean = (string) preg_replace('/javascript\s*:/i', '', $clean);
        $clean = (string) preg_replace('/behavior\s*:[^;]*;?/i', '', $clean);

        return trim($clean);
    }

    /**
     * Validate and sanitize whitelisted CSS custom property tokens.
     *
     * @param  array<string, mixed>  $rawTokens
     * @return array<string, string>
     */
    public function sanitizeTokens(array $rawTokens): array
    {
        $allowedKeys = [
            'brand_primary',
            'brand_secondary',
            'accent_color',
            'radius_card',
            'font_family',
        ];

        $sanitized = [];

        foreach ($allowedKeys as $key) {
            if (! isset($rawTokens[$key]) || ! is_string($rawTokens[$key])) {
                continue;
            }

            $value = trim($rawTokens[$key]);
            if ($value === '') {
                continue;
            }

            if (str_contains($key, 'color') || str_starts_with($key, 'brand_')) {
                if (preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1) {
                    $sanitized[$key] = strtoupper($value);
                }
            } elseif ($key === 'radius_card') {
                if (preg_match('/^\d{1,2}(?:px|rem)$/', $value) === 1) {
                    $sanitized[$key] = $value;
                }
            } elseif ($key === 'font_family') {
                if (preg_match('/^[A-Za-z0-9 ,\-"\']{2,80}$/', $value) === 1) {
                    $sanitized[$key] = $value;
                }
            }
        }

        return $sanitized;
    }
}

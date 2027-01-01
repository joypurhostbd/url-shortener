<?php

declare(strict_types=1);

namespace Modules\Appearance\Data;

use Modules\Appearance\Enums\ColorScheme;

final readonly class ThemeData
{
    /**
     * @param  array<string, string>  $tokens
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $parentSlug,
        public ColorScheme $colorScheme,
        public array $tokens,
        public string $customCss,
        public string $headerHtml,
        public string $footerHtml,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'parent_slug' => $this->parentSlug,
            'color_scheme' => $this->colorScheme->value,
            'tokens' => $this->tokens,
            'custom_css' => $this->customCss,
            'header_html' => $this->headerHtml,
            'footer_html' => $this->footerHtml,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $rawTokens = is_array($data['tokens'] ?? null) ? $data['tokens'] : [];
        $tokens = [];
        foreach ($rawTokens as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $tokens[$k] = $v;
            }
        }

        return new self(
            slug: (string) $data['slug'],
            name: (string) $data['name'],
            parentSlug: is_string($data['parent_slug'] ?? null) ? $data['parent_slug'] : null,
            colorScheme: ColorScheme::tryFrom((string) ($data['color_scheme'] ?? 'default')) ?? ColorScheme::Default,
            tokens: $tokens,
            customCss: (string) ($data['custom_css'] ?? ''),
            headerHtml: (string) ($data['header_html'] ?? ''),
            footerHtml: (string) ($data['footer_html'] ?? ''),
        );
    }
}

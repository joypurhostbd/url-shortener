<?php

declare(strict_types=1);

namespace Modules\Appearance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Appearance\Contracts\ThemeResolver;
use Modules\Appearance\Enums\ColorScheme;
use Modules\Appearance\Services\SafeHtmlSanitizer;
use Modules\Appearance\Services\ThemeCssSanitizer;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $parent_slug
 * @property ColorScheme $color_scheme
 * @property bool $is_active
 * @property bool $is_system
 * @property array<string, string>|null $tokens
 * @property string|null $custom_css
 * @property string|null $header_html
 * @property string|null $footer_html
 */
#[Table('themes')]
#[Fillable([
    'slug',
    'name',
    'parent_slug',
    'color_scheme',
    'is_active',
    'is_system',
    'tokens',
    'custom_css',
    'header_html',
    'footer_html',
])]
class Theme extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'color_scheme' => 'default',
        'is_active' => false,
        'is_system' => false,
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $theme): void {
            $cssSanitizer = new ThemeCssSanitizer;
            $htmlSanitizer = new SafeHtmlSanitizer;

            $theme->slug = strtolower(trim($theme->slug));
            $theme->tokens = $cssSanitizer->sanitizeTokens($theme->tokens ?? []);
            $theme->custom_css = $cssSanitizer->sanitize($theme->custom_css);
            $theme->header_html = $htmlSanitizer->sanitize($theme->header_html);
            $theme->footer_html = $htmlSanitizer->sanitize($theme->footer_html);
        });

        static::saved(static function (self $theme): void {
            if ($theme->is_active) {
                self::query()->whereKeyNot($theme->id)->where('is_active', true)->update(['is_active' => false]);
            }
            if (app()->bound(ThemeResolver::class)) {
                app(ThemeResolver::class)->flushCache();
            }
        });

        static::deleted(static function (): void {
            if (app()->bound(ThemeResolver::class)) {
                app(ThemeResolver::class)->flushCache();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'color_scheme' => ColorScheme::class,
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'tokens' => 'array',
        ];
    }
}

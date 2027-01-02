<?php

declare(strict_types=1);

namespace Modules\Appearance\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Schema;
use Modules\Appearance\Contracts\ThemeResolver;
use Modules\Appearance\Data\AdSlotData;
use Modules\Appearance\Data\ThemeData;
use Modules\Appearance\Enums\ColorScheme;
use Modules\Appearance\Models\AdSlot;
use Modules\Appearance\Models\Theme;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

final class CachedThemeResolver implements ThemeResolver
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly FeatureManager $features,
        private readonly EntitlementChecker $entitlements,
        private readonly string $cachePrefix,
        private readonly int $ttlSeconds,
    ) {}

    public function activeTheme(): ThemeData
    {
        /** @var array<string, mixed>|null $cached */
        $cached = $this->cache->remember(
            $this->cachePrefix.'active_theme',
            $this->ttlSeconds,
            function (): ?array {
                if (! Schema::hasTable('themes')) {
                    return null;
                }

                $theme = Theme::query()->where('is_active', true)->first();
                if (! $theme instanceof Theme) {
                    return null;
                }

                // Child theme inheritance: merge parent tokens & CSS underneath child overrides
                $tokens = $theme->tokens ?? [];
                $customCss = (string) ($theme->custom_css ?? '');
                $headerHtml = (string) ($theme->header_html ?? '');
                $footerHtml = (string) ($theme->footer_html ?? '');

                if ($theme->parent_slug !== null && $theme->parent_slug !== '') {
                    $parent = Theme::query()->where('slug', $theme->parent_slug)->first();
                    if ($parent instanceof Theme) {
                        $tokens = array_merge($parent->tokens ?? [], $tokens);
                        $parentCss = trim((string) ($parent->custom_css ?? ''));
                        $customCss = trim($parentCss."\n".$customCss);
                        if ($headerHtml === '') {
                            $headerHtml = (string) ($parent->header_html ?? '');
                        }
                        if ($footerHtml === '') {
                            $footerHtml = (string) ($parent->footer_html ?? '');
                        }
                    }
                }

                return (new ThemeData(
                    slug: $theme->slug,
                    name: $theme->name,
                    parentSlug: $theme->parent_slug,
                    colorScheme: $theme->color_scheme,
                    tokens: $tokens,
                    customCss: $customCss,
                    headerHtml: $headerHtml,
                    footerHtml: $footerHtml,
                ))->toArray();
            },
        );

        return is_array($cached) ? ThemeData::fromArray($cached) : $this->fallbackTheme();
    }

    public function activeScheme(): ColorScheme
    {
        $sessionKey = (string) config('appearance.scheme_session_key', 'jph_color_scheme');
        $cookieName = (string) config('appearance.scheme_cookie_name', 'jph_color_scheme');

        $preferred = null;
        if (request()->hasSession()) {
            $preferred = request()->session()->get($sessionKey);
        }
        $preferred ??= request()->cookie($cookieName);

        if (is_string($preferred)) {
            $parsed = ColorScheme::tryFrom($preferred);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return $this->activeTheme()->colorScheme;
    }

    public function renderStyleBlock(): string
    {
        $theme = $this->activeTheme();
        $vars = [];

        foreach ($theme->tokens as $key => $val) {
            $cssVar = '--jph-'.str_replace('_', '-', $key);
            $vars[] = "    {$cssVar}: {$val};";
        }

        $block = '';
        if ($vars !== []) {
            $block .= ":root {\n".implode("\n", $vars)."\n}\n";
        }

        if ($theme->customCss !== '') {
            $block .= $theme->customCss."\n";
        }

        return trim($block);
    }

    public function resolveAdSlot(string $placement, ?User $viewer = null): ?AdSlotData
    {
        if (! $this->features->enabled(Feature::Advertisements)) {
            return null;
        }

        /** @var array<string, mixed>|false $cached */
        $cached = $this->cache->remember(
            $this->cachePrefix.'ad_slot:'.$placement,
            $this->ttlSeconds,
            static function () use ($placement): array|false {
                if (! Schema::hasTable('ad_slots')) {
                    return false;
                }

                $slot = AdSlot::query()
                    ->where('placement', $placement)
                    ->where('is_active', true)
                    ->first();

                return $slot instanceof AdSlot ? $slot->toData()->toArray() : false;
            },
        );

        if (! is_array($cached)) {
            return null;
        }

        $slot = AdSlotData::fromArray($cached);

        if ($slot->hideForPaidPlans && $viewer instanceof User) {
            $plan = $this->entitlements->activePlanFor($viewer->id);
            if ($plan !== null && ! $plan->isDefault && $plan->priceMonthlyMinor > 0) {
                return null;
            }
        }

        return $slot;
    }

    public function flushCache(): void
    {
        $this->cache->forget($this->cachePrefix.'active_theme');

        foreach (['home_top', 'home_bottom', 'splash_banner', 'bio_footer', 'blog_sidebar'] as $placement) {
            $this->cache->forget($this->cachePrefix.'ad_slot:'.$placement);
        }
    }

    private function fallbackTheme(): ThemeData
    {
        return new ThemeData(
            slug: 'joypurhost-default',
            name: 'JoypurHost Default',
            parentSlug: null,
            colorScheme: ColorScheme::Default,
            tokens: [
                'brand_primary' => '#4F46E5',
                'brand_secondary' => '#0EA5E9',
                'accent_color' => '#10B981',
                'radius_card' => '16px',
            ],
            customCss: '',
            headerHtml: '',
            footerHtml: '',
        );
    }
}

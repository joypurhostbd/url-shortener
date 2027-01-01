<?php

declare(strict_types=1);

namespace Modules\Appearance\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Appearance\Enums\AdPlacement;
use Modules\Appearance\Enums\ColorScheme;
use Modules\Appearance\Models\AdSlot;
use Modules\Appearance\Models\Theme;

final class AppearanceSeeder extends Seeder
{
    public function run(): void
    {
        Theme::query()->updateOrCreate(
            ['slug' => 'joypurhost-default'],
            [
                'name' => 'JoypurHost Default (Adaptive)',
                'parent_slug' => null,
                'color_scheme' => ColorScheme::Default,
                'is_active' => true,
                'is_system' => true,
                'tokens' => [
                    'brand_primary' => '#4F46E5',
                    'brand_secondary' => '#0EA5E9',
                    'accent_color' => '#10B981',
                    'radius_card' => '16px',
                ],
                'custom_css' => '',
                'header_html' => '',
                'footer_html' => '',
            ],
        );

        Theme::query()->updateOrCreate(
            ['slug' => 'joypurhost-light'],
            [
                'name' => 'JoypurHost Clean Light',
                'parent_slug' => 'joypurhost-default',
                'color_scheme' => ColorScheme::Light,
                'is_active' => false,
                'is_system' => true,
                'tokens' => [
                    'brand_primary' => '#2563EB',
                ],
            ],
        );

        Theme::query()->updateOrCreate(
            ['slug' => 'joypurhost-dark'],
            [
                'name' => 'JoypurHost Midnight Dark',
                'parent_slug' => 'joypurhost-default',
                'color_scheme' => ColorScheme::Dark,
                'is_active' => false,
                'is_system' => true,
                'tokens' => [
                    'brand_primary' => '#6366F1',
                    'accent_color' => '#34D399',
                ],
            ],
        );

        foreach (AdPlacement::cases() as $placement) {
            AdSlot::query()->updateOrCreate(
                ['placement' => $placement->value],
                [
                    'name' => $placement->label(),
                    'is_active' => false,
                    'hide_for_paid_plans' => true,
                ],
            );
        }
    }
}

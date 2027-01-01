<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Appearance\Filament\Resources\AdSlots\AdSlotResource;
use Modules\Appearance\Filament\Resources\Themes\ThemeResource;

class AppearanceFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'appearance';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            ThemeResource::class,
            AdSlotResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

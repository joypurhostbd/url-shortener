<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Analytics\Filament\Widgets\PlatformTrafficWidget;

final class AnalyticsFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'analytics';
    }

    public function register(Panel $panel): void
    {
        $panel->widgets([
            PlatformTrafficWidget::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

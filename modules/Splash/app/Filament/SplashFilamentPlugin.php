<?php

declare(strict_types=1);

namespace Modules\Splash\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Splash\Filament\Resources\SplashPages\SplashPageResource;

final class SplashFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'splash';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            SplashPageResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

<?php

declare(strict_types=1);

namespace Modules\Pixel\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Pixel\Filament\Resources\Pixels\PixelResource;

final class PixelFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'pixel';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            PixelResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

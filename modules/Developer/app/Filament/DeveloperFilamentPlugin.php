<?php

declare(strict_types=1);

namespace Modules\Developer\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Developer\Filament\Resources\ApiTokens\ApiTokenResource;

class DeveloperFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'developer';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            ApiTokenResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

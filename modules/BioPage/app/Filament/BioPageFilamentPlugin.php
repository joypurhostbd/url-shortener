<?php

declare(strict_types=1);

namespace Modules\BioPage\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\BioPage\Filament\Resources\BioPages\BioPageResource;

final class BioPageFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'biopage';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            BioPageResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

<?php

declare(strict_types=1);

namespace Modules\Link\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Link\Filament\Resources\Links\LinkResource;

final class LinkFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'link';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            LinkResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

<?php

declare(strict_types=1);

namespace Modules\Domain\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Domain\Filament\Resources\Domains\DomainResource;

final class DomainFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'domain';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            DomainResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

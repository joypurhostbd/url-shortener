<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Core\Filament\Pages\ManageSettings;

final class CoreFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'core';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            ManageSettings::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

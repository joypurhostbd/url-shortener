<?php

declare(strict_types=1);

namespace Modules\Identity\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Identity\Filament\Pages\ManageSocialAuthSettings;

class IdentityFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'identity';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            ManageSocialAuthSettings::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

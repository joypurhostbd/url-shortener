<?php

declare(strict_types=1);

namespace Modules\System\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\System\Filament\Pages\GitDeploymentsPage;
use Modules\System\Filament\Pages\SystemHealthPage;
use Modules\System\Filament\Pages\SystemUpdaterPage;

class SystemFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'system';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            SystemHealthPage::class,
            SystemUpdaterPage::class,
            GitDeploymentsPage::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

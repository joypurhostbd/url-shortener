<?php

declare(strict_types=1);

namespace Modules\Team\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Team\Filament\Resources\Workspaces\WorkspaceResource;

final class TeamFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'team';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            WorkspaceResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

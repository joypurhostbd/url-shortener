<?php

declare(strict_types=1);

namespace Modules\Campaign\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Campaign\Filament\Resources\Campaigns\CampaignResource;

final class CampaignFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'campaign';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            CampaignResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

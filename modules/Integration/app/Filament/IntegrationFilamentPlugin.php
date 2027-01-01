<?php

declare(strict_types=1);

namespace Modules\Integration\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Integration\Filament\Pages\ManageIntegrationSettings;
use Modules\Integration\Filament\Resources\WebhookEndpoints\WebhookEndpointResource;

class IntegrationFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'integration';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                WebhookEndpointResource::class,
            ])
            ->pages([
                ManageIntegrationSettings::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}

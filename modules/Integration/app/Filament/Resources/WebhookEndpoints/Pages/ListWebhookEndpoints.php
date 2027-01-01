<?php

declare(strict_types=1);

namespace Modules\Integration\Filament\Resources\WebhookEndpoints\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Integration\Filament\Resources\WebhookEndpoints\WebhookEndpointResource;

class ListWebhookEndpoints extends ListRecords
{
    protected static string $resource = WebhookEndpointResource::class;
}

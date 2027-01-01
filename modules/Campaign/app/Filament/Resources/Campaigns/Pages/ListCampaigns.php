<?php

declare(strict_types=1);

namespace Modules\Campaign\Filament\Resources\Campaigns\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Campaign\Filament\Resources\Campaigns\CampaignResource;

class ListCampaigns extends ListRecords
{
    protected static string $resource = CampaignResource::class;
}

<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\AdSlots\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Appearance\Filament\Resources\AdSlots\AdSlotResource;

class ListAdSlots extends ListRecords
{
    protected static string $resource = AdSlotResource::class;
}

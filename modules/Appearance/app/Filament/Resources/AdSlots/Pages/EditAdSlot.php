<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\AdSlots\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Appearance\Filament\Resources\AdSlots\AdSlotResource;

class EditAdSlot extends EditRecord
{
    protected static string $resource = AdSlotResource::class;
}

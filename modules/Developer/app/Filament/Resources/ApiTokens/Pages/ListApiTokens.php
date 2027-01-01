<?php

declare(strict_types=1);

namespace Modules\Developer\Filament\Resources\ApiTokens\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Developer\Filament\Resources\ApiTokens\ApiTokenResource;

class ListApiTokens extends ListRecords
{
    protected static string $resource = ApiTokenResource::class;
}

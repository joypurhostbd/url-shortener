<?php

declare(strict_types=1);

namespace Modules\Link\Filament\Resources\Links\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Link\Filament\Resources\Links\LinkResource;

class ListLinks extends ListRecords
{
    protected static string $resource = LinkResource::class;
}

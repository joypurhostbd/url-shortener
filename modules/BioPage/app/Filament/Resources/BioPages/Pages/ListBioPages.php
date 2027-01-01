<?php

declare(strict_types=1);

namespace Modules\BioPage\Filament\Resources\BioPages\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\BioPage\Filament\Resources\BioPages\BioPageResource;

class ListBioPages extends ListRecords
{
    protected static string $resource = BioPageResource::class;
}

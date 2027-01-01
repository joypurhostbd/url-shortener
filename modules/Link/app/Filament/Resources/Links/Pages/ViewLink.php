<?php

declare(strict_types=1);

namespace Modules\Link\Filament\Resources\Links\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\Link\Filament\Resources\Links\LinkResource;

class ViewLink extends ViewRecord
{
    protected static string $resource = LinkResource::class;
}

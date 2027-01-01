<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\CustomPages\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cms\Filament\Resources\CustomPages\CustomPageResource;

class CreateCustomPage extends CreateRecord
{
    protected static string $resource = CustomPageResource::class;
}

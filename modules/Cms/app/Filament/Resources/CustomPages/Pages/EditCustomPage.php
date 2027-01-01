<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\CustomPages\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Cms\Filament\Resources\CustomPages\CustomPageResource;

class EditCustomPage extends EditRecord
{
    protected static string $resource = CustomPageResource::class;
}

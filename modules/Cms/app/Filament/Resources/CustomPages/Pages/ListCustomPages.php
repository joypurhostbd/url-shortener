<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\CustomPages\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Cms\Filament\Resources\CustomPages\CustomPageResource;

class ListCustomPages extends ListRecords
{
    protected static string $resource = CustomPageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

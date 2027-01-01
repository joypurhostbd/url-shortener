<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\Themes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Appearance\Filament\Resources\Themes\ThemeResource;

class ListThemes extends ListRecords
{
    protected static string $resource = ThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

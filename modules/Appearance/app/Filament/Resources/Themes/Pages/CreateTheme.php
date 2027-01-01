<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\Themes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Appearance\Filament\Resources\Themes\ThemeResource;

class CreateTheme extends CreateRecord
{
    protected static string $resource = ThemeResource::class;
}

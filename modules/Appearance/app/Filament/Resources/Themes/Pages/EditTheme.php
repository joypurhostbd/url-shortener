<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\Themes\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Appearance\Filament\Resources\Themes\ThemeResource;

class EditTheme extends EditRecord
{
    protected static string $resource = ThemeResource::class;
}

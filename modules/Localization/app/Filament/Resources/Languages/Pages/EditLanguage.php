<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Languages\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Localization\Filament\Resources\Languages\LanguageResource;

class EditLanguage extends EditRecord
{
    protected static string $resource = LanguageResource::class;
}

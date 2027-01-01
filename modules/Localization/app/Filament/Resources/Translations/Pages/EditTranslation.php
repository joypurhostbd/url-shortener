<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Translations\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Localization\Filament\Resources\Translations\TranslationResource;

class EditTranslation extends EditRecord
{
    protected static string $resource = TranslationResource::class;
}

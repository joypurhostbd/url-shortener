<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Translations\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Localization\Filament\Resources\Translations\TranslationResource;

class CreateTranslation extends CreateRecord
{
    protected static string $resource = TranslationResource::class;
}

<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\HelpCategories\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Cms\Filament\Resources\HelpCategories\HelpCategoryResource;

class EditHelpCategory extends EditRecord
{
    protected static string $resource = HelpCategoryResource::class;
}

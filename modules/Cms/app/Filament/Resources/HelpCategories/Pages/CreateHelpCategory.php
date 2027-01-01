<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\HelpCategories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cms\Filament\Resources\HelpCategories\HelpCategoryResource;

class CreateHelpCategory extends CreateRecord
{
    protected static string $resource = HelpCategoryResource::class;
}

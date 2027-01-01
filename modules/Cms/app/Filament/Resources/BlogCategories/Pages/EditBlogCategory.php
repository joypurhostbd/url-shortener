<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\BlogCategories\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Cms\Filament\Resources\BlogCategories\BlogCategoryResource;

class EditBlogCategory extends EditRecord
{
    protected static string $resource = BlogCategoryResource::class;
}

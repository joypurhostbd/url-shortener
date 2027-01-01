<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\BlogCategories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cms\Filament\Resources\BlogCategories\BlogCategoryResource;

class CreateBlogCategory extends CreateRecord
{
    protected static string $resource = BlogCategoryResource::class;
}

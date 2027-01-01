<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\BlogPosts\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Cms\Filament\Resources\BlogPosts\BlogPostResource;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;
}

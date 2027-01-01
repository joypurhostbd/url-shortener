<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\BlogPosts\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cms\Filament\Resources\BlogPosts\BlogPostResource;

class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;
}

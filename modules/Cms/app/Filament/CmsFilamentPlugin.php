<?php

declare(strict_types=1);

namespace Modules\Cms\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Cms\Filament\Resources\BlogCategories\BlogCategoryResource;
use Modules\Cms\Filament\Resources\BlogPosts\BlogPostResource;
use Modules\Cms\Filament\Resources\CustomPages\CustomPageResource;
use Modules\Cms\Filament\Resources\HelpArticles\HelpArticleResource;
use Modules\Cms\Filament\Resources\HelpCategories\HelpCategoryResource;

class CmsFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'cms';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            BlogCategoryResource::class,
            BlogPostResource::class,
            CustomPageResource::class,
            HelpCategoryResource::class,
            HelpArticleResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

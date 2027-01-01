<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\HelpArticles\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cms\Filament\Resources\HelpArticles\HelpArticleResource;

class CreateHelpArticle extends CreateRecord
{
    protected static string $resource = HelpArticleResource::class;
}

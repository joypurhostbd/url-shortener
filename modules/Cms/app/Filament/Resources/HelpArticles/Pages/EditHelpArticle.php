<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\HelpArticles\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Cms\Filament\Resources\HelpArticles\HelpArticleResource;

class EditHelpArticle extends EditRecord
{
    protected static string $resource = HelpArticleResource::class;
}

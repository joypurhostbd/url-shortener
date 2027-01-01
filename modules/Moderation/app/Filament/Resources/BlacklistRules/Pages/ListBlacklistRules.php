<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament\Resources\BlacklistRules\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Moderation\Filament\Resources\BlacklistRules\BlacklistRuleResource;

class ListBlacklistRules extends ListRecords
{
    protected static string $resource = BlacklistRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

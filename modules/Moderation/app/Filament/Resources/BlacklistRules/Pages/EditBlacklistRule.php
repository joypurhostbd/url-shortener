<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament\Resources\BlacklistRules\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Moderation\Filament\Resources\BlacklistRules\BlacklistRuleResource;

class EditBlacklistRule extends EditRecord
{
    protected static string $resource = BlacklistRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

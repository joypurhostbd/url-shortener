<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament\Resources\BlacklistRules\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Moderation\Filament\Resources\BlacklistRules\BlacklistRuleResource;

class CreateBlacklistRule extends CreateRecord
{
    protected static string $resource = BlacklistRuleResource::class;
}

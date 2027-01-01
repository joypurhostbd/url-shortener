<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Filament\Resources\AiUsageLogs\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\AiCopilot\Filament\Resources\AiUsageLogs\AiUsageLogResource;

class ListAiUsageLogs extends ListRecords
{
    protected static string $resource = AiUsageLogResource::class;
}

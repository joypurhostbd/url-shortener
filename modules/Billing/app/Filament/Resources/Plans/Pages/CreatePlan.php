<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\Plans\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Billing\Filament\Resources\Plans\PlanResource;

class CreatePlan extends CreateRecord
{
    protected static string $resource = PlanResource::class;
}

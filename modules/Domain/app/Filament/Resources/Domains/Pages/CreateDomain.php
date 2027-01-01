<?php

declare(strict_types=1);

namespace Modules\Domain\Filament\Resources\Domains\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Domain\Filament\Resources\Domains\DomainResource;

class CreateDomain extends CreateRecord
{
    protected static string $resource = DomainResource::class;
}

<?php

declare(strict_types=1);

namespace Modules\QrCode\Filament\Resources\QrCodes\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\QrCode\Filament\Resources\QrCodes\QrCodeResource;

class ListQrCodes extends ListRecords
{
    protected static string $resource = QrCodeResource::class;
}

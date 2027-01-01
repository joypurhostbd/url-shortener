<?php

declare(strict_types=1);

namespace Modules\Pixel\Filament\Resources\Pixels\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Pixel\Filament\Resources\Pixels\PixelResource;

class ListPixels extends ListRecords
{
    protected static string $resource = PixelResource::class;
}

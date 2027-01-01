<?php

declare(strict_types=1);

namespace Modules\Splash\Filament\Resources\SplashPages\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Splash\Filament\Resources\SplashPages\SplashPageResource;

class ListSplashPages extends ListRecords
{
    protected static string $resource = SplashPageResource::class;
}

<?php

declare(strict_types=1);

namespace Modules\QrCode\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\QrCode\Filament\Resources\QrCodes\QrCodeResource;

final class QrCodeFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'qrcode';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            QrCodeResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

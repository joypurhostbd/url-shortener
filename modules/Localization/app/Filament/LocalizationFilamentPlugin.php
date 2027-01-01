<?php

declare(strict_types=1);

namespace Modules\Localization\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Localization\Filament\Resources\Languages\LanguageResource;
use Modules\Localization\Filament\Resources\Translations\TranslationResource;

class LocalizationFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'localization';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            LanguageResource::class,
            TranslationResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}

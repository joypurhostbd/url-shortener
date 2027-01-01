<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\AiCopilot\Filament\Pages\ManageAiSettings;
use Modules\AiCopilot\Filament\Resources\AiUsageLogs\AiUsageLogResource;

class AiCopilotFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'ai-copilot';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                AiUsageLogResource::class,
            ])
            ->pages([
                ManageAiSettings::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}

<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Moderation\Filament\Pages\ManageModerationSettings;
use Modules\Moderation\Filament\Resources\BlacklistRules\BlacklistRuleResource;

final class ModerationFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'moderation';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                BlacklistRuleResource::class,
            ])
            ->pages([
                ManageModerationSettings::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

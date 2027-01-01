<?php

declare(strict_types=1);

namespace Modules\Splash\Enums;

enum SplashKind: string
{
    case Splash = 'splash';
    case Overlay = 'overlay';

    public function label(): string
    {
        return match ($this) {
            self::Splash => 'Custom Splash Page',
            self::Overlay => 'CTA Overlay Banner',
        };
    }
}

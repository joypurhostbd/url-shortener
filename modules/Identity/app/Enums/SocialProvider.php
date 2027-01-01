<?php

declare(strict_types=1);

namespace Modules\Identity\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case Facebook = 'facebook';
    case X = 'x';

    public function label(): string
    {
        return match ($this) {
            self::Google => 'Google',
            self::Facebook => 'Facebook',
            self::X => 'X (Twitter)',
        };
    }
}

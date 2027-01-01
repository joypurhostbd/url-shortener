<?php

declare(strict_types=1);

namespace Modules\System\Enums;

enum UpdateStatus: string
{
    case Checking = 'checking';
    case BackingUp = 'backing_up';
    case Applying = 'applying';
    case Completed = 'completed';
    case RolledBack = 'rolled_back';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Checking => 'Checking',
            self::BackingUp => 'Backing Up',
            self::Applying => 'Applying',
            self::Completed => 'Completed',
            self::RolledBack => 'Rolled Back',
            self::Failed => 'Failed',
        };
    }
}

<?php

declare(strict_types=1);

namespace Modules\System\Enums;

enum DeploymentStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Preparing = 'preparing';
    case Running = 'running';
    case Activating = 'activating';
    case Active = 'active';
    case Failed = 'failed';
    case RolledBack = 'rolled_back';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Active,
            self::Failed,
            self::RolledBack,
            self::Cancelled,
        ], true);
    }

    public function isInProgress(): bool
    {
        return ! $this->isTerminal();
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Queued => 'Queued',
            self::Preparing => 'Preparing',
            self::Running => 'Running',
            self::Activating => 'Activating',
            self::Active => 'Active',
            self::Failed => 'Failed',
            self::RolledBack => 'Rolled Back',
            self::Cancelled => 'Cancelled',
        };
    }
}

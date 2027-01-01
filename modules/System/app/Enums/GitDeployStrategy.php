<?php

declare(strict_types=1);

namespace Modules\System\Enums;

enum GitDeployStrategy: string
{
    case InPlace = 'in_place';
    case AtomicSymlink = 'atomic_symlink';

    public function label(): string
    {
        return match ($this) {
            self::InPlace => 'In-Place Fast-Forward (Single Directory)',
            self::AtomicSymlink => 'Zero-Downtime Atomic Symlink (releases/ + shared/ + current)',
        };
    }
}

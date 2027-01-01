<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case User = 'user';

    /**
     * Roles permitted to access the Filament administration panel.
     *
     * @return list<string>
     */
    public static function adminPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::Admin->value,
        ];
    }

    /**
     * All defined role names.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Administrator',
            self::User => 'User',
        };
    }
}

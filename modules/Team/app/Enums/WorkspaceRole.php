<?php

declare(strict_types=1);

namespace Modules\Team\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Editor => 'Editor',
            self::Viewer => 'Viewer',
        };
    }

    public function allows(WorkspacePermission $permission): bool
    {
        return match ($permission) {
            WorkspacePermission::View => true,
            WorkspacePermission::Edit => in_array($this, [self::Owner, self::Admin, self::Editor], true),
            WorkspacePermission::Delete => in_array($this, [self::Owner, self::Admin, self::Editor], true),
            WorkspacePermission::ManageTeam => in_array($this, [self::Owner, self::Admin], true),
        };
    }

    /**
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Admin, self::Editor, self::Viewer];
    }
}

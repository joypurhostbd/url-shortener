<?php

declare(strict_types=1);

namespace Modules\Team\Enums;

enum WorkspacePermission: string
{
    case View = 'view';
    case Edit = 'edit';
    case Delete = 'delete';
    case ManageTeam = 'manage_team';
}

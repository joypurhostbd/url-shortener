<?php

declare(strict_types=1);

namespace Modules\Link\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Link\Models\Link;

final class LinkPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasAnyRole(RoleName::adminPanelRoles())) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Link $link): bool
    {
        return $link->user_id !== null && $link->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Link $link): bool
    {
        return $link->user_id !== null && $link->user_id === $user->id;
    }

    public function delete(User $user, Link $link): bool
    {
        return $link->user_id !== null && $link->user_id === $user->id;
    }
}

<?php

declare(strict_types=1);

namespace Modules\BioPage\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\BioPage\Models\BioPage;

final class BioPagePolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasAnyRole(RoleName::adminPanelRoles())) {
            return true;
        }

        return null;
    }

    public function view(User $user, BioPage $page): bool
    {
        return $page->user_id === $user->id;
    }

    public function update(User $user, BioPage $page): bool
    {
        return $page->user_id === $user->id;
    }

    public function delete(User $user, BioPage $page): bool
    {
        return $page->user_id === $user->id;
    }
}

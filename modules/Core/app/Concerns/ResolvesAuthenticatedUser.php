<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use App\Models\User;

trait ResolvesAuthenticatedUser
{
    protected function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Domain\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Domain\Models\Domain;

final class DeleteCustomDomainAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): void
    {
        $domain = Domain::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('delete', $domain);

        $domain->delete();
    }
}

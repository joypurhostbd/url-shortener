<?php

declare(strict_types=1);

namespace Modules\Splash\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Splash\Models\SplashPage;

final class DeleteSplashPageAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): void
    {
        $page = SplashPage::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('delete', $page);

        $page->delete();
    }
}

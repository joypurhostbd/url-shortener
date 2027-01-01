<?php

declare(strict_types=1);

namespace Modules\Pixel\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Pixel\Models\Pixel;

final class DeletePixelAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): void
    {
        $pixel = Pixel::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('delete', $pixel);

        $pixel->delete();
    }
}

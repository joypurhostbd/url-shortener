<?php

declare(strict_types=1);

namespace Modules\BioPage\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\BioPage\Models\BioPage;

final class DeleteBioPageAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): void
    {
        $page = BioPage::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('delete', $page);

        if ($page->avatar_path !== null && $page->avatar_path !== '') {
            $disk = (string) config('biopage.avatar_disk', 'public');
            Storage::disk($disk)->delete($page->avatar_path);
        }

        $page->delete();
    }
}

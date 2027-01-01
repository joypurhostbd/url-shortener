<?php

declare(strict_types=1);

namespace Modules\Link\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Link\Data\LinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Models\Link;
use Modules\Moderation\Contracts\UrlSafetyChecker;

final class UpdateShortLinkAction
{
    public function __construct(
        private readonly UrlSafetyChecker $urlSafety,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId, UpdateLinkData $data): LinkData
    {
        $link = Link::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('update', $link);

        $url = trim($data->originalUrl);
        $safetyResult = $this->urlSafety->check($url);

        if (! $safetyResult->allowed) {
            throw ValidationException::withMessages([
                'original_url' => $safetyResult->reason ?? 'This destination URL is not allowed.',
            ]);
        }

        $attributes = [
            'original_url' => $url,
            'title' => $data->title !== null && trim($data->title) !== '' ? trim($data->title) : null,
            'status' => $data->status,
            'redirect_type' => $data->redirectType,
            'expires_at' => $data->expiresAt,
            'max_clicks' => $data->maxClicks !== null && $data->maxClicks > 0 ? $data->maxClicks : null,
        ];

        if ($data->clearPassword) {
            $attributes['password_hash'] = null;
        } elseif ($data->password !== null && $data->password !== '') {
            $attributes['password_hash'] = Hash::make($data->password);
        }

        $link->update($attributes);

        return $link->refresh()->toData();
    }
}

<?php

declare(strict_types=1);

namespace Modules\Identity\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Identity\Data\SocialUserData;
use Modules\Identity\Models\SocialAccount;
use Spatie\Permission\Models\Role;

final class HandleSocialCallbackAction
{
    public function __construct(
        private readonly FeatureManager $features,
    ) {}

    public function execute(SocialUserData $socialUser): User
    {
        if (! $this->features->enabled(Feature::SocialLogins)) {
            throw ValidationException::withMessages(['social' => 'Social logins are currently disabled.']);
        }

        $existingLink = SocialAccount::query()
            ->with('user')
            ->where('provider', $socialUser->provider->value)
            ->where('provider_user_id', $socialUser->providerUserId)
            ->first();

        if ($existingLink instanceof SocialAccount) {
            $existingLink->update([
                'email' => $socialUser->email ?? $existingLink->email,
                'avatar_url' => $socialUser->avatarUrl ?? $existingLink->avatar_url,
            ]);

            return $existingLink->user;
        }

        return DB::transaction(function () use ($socialUser): User {
            $user = null;

            if ($socialUser->email !== null && $socialUser->emailVerified) {
                $user = User::query()->where('email', $socialUser->email)->first();
            }

            if (! $user instanceof User) {
                if ($this->features->enabled(Feature::PrivateMode) || ! $this->features->enabled(Feature::Registration)) {
                    throw ValidationException::withMessages([
                        'social' => 'New account registration is disabled. Please contact an administrator.',
                    ]);
                }

                $email = $socialUser->email ?? "{$socialUser->provider->value}-{$socialUser->providerUserId}@social.local";

                $user = User::query()->create([
                    'name' => $socialUser->name,
                    'email' => $email,
                    'password' => Str::password(32),
                ]);

                if ($socialUser->emailVerified) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                if ($user->roles()->count() === 0 && Role::query()->where('name', RoleName::User->value)->exists()) {
                    $user->assignRole(RoleName::User->value);
                }
            }

            SocialAccount::query()->create([
                'user_id' => $user->id,
                'provider' => $socialUser->provider,
                'provider_user_id' => $socialUser->providerUserId,
                'email' => $socialUser->email,
                'avatar_url' => $socialUser->avatarUrl,
            ]);

            return $user;
        });
    }
}

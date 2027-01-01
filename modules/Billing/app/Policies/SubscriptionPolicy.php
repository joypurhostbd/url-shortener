<?php

declare(strict_types=1);

namespace Modules\Billing\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Billing\Models\Subscription;

final class SubscriptionPolicy
{
    public function view(User $user, Subscription $subscription): bool
    {
        return $subscription->user_id === $user->id || $user->hasAnyRole(RoleName::adminPanelRoles());
    }

    public function cancel(User $user, Subscription $subscription): bool
    {
        return $subscription->user_id === $user->id || $user->hasAnyRole(RoleName::adminPanelRoles());
    }
}

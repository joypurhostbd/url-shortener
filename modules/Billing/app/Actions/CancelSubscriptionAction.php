<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Subscription;

final class CancelSubscriptionAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, Subscription $subscription): Subscription
    {
        Gate::forUser($actor)->authorize('cancel', $subscription);

        $subscription->update([
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => now(),
            'auto_renew' => false,
        ]);

        return $subscription->refresh();
    }
}

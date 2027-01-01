<?php

declare(strict_types=1);

namespace Modules\Integration\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Integration\Models\WebhookEndpoint;

final class WebhookPolicy
{
    public function delete(User $user, WebhookEndpoint $endpoint): bool
    {
        return $endpoint->user_id === $user->id || $user->hasAnyRole(RoleName::adminPanelRoles());
    }
}

<?php

declare(strict_types=1);

namespace Modules\Billing\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Billing\Models\Invoice;

final class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->id || $user->hasAnyRole(RoleName::adminPanelRoles());
    }
}

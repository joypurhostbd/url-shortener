<?php

declare(strict_types=1);

namespace Modules\QrCode\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\QrCode\Models\QrCode;

final class QrCodePolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasAnyRole(RoleName::adminPanelRoles())) {
            return true;
        }

        return null;
    }

    public function view(User $user, QrCode $qrCode): bool
    {
        return $qrCode->user_id === $user->id;
    }

    public function update(User $user, QrCode $qrCode): bool
    {
        return $qrCode->user_id === $user->id;
    }

    public function delete(User $user, QrCode $qrCode): bool
    {
        return $qrCode->user_id === $user->id;
    }
}

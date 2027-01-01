<?php

declare(strict_types=1);

namespace Modules\QrCode\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\QrCode\Models\QrCode;

final class DeleteQrCodeAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): void
    {
        $qrCode = QrCode::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('delete', $qrCode);

        if ($qrCode->logo_path !== null && $qrCode->logo_path !== '') {
            $disk = (string) config('qrcode.logo_disk', 'public');
            Storage::disk($disk)->delete($qrCode->logo_path);
        }

        $qrCode->delete();
    }
}

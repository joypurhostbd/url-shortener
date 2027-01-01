<?php

declare(strict_types=1);

namespace Modules\QrCode\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanQuota;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\QrCode\Data\QrStyleData;
use Modules\QrCode\Enums\QrType;
use Modules\QrCode\Models\QrCode;
use Modules\QrCode\Services\QrPayloadBuilder;

final class CreateQrCodeAction
{
    public function __construct(
        private readonly QrPayloadBuilder $payloadBuilder,
        private readonly UrlSafetyChecker $urlSafety,
        private readonly CreateShortLinkAction $createShortLink,
        private readonly EntitlementChecker $entitlements,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(
        User $user,
        string $name,
        QrType $type,
        array $payload,
        QrStyleData $style,
        bool $isDynamic = false,
        bool $isPublic = true,
        ?string $logoPath = null,
    ): QrCode {
        $this->entitlements->assertWithinQuota(
            $user->id,
            null,
            PlanQuota::QrCodes,
            QrCode::query()->where('user_id', $user->id)->count(),
        );

        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw ValidationException::withMessages(['name' => 'QR code name is required.']);
        }

        if ($type === QrType::Url) {
            $url = trim((string) ($payload['url'] ?? ''));
            $safety = $this->urlSafety->check($url);

            if (! $safety->allowed) {
                throw ValidationException::withMessages([
                    'payload_url' => $safety->reason ?? 'This destination URL is not allowed.',
                ]);
            }

            $payload['url'] = $url;
        }

        try {
            $this->payloadBuilder->build($type, $payload);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'payload' => $exception->getMessage(),
            ]);
        }

        $linkId = null;

        if ($isDynamic && $type === QrType::Url) {
            $link = $this->createShortLink->execute(new CreateLinkData(
                originalUrl: (string) $payload['url'],
                userId: $user->id,
                title: $trimmedName.' (QR)',
            ));
            $linkId = $link->id;
        }

        return QrCode::query()->create([
            'user_id' => $user->id,
            'link_id' => $linkId,
            'name' => $trimmedName,
            'type' => $type,
            'payload' => $payload,
            'style' => $style->toArray(),
            'logo_path' => $logoPath,
            'is_dynamic' => $isDynamic,
            'is_public' => $isPublic,
        ]);
    }
}

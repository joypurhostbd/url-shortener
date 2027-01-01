<?php

declare(strict_types=1);

namespace Modules\Domain\Actions;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Enums\DnsVerificationMethod;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;

final class AddCustomDomainAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly EntitlementChecker $entitlements,
    ) {}

    public function execute(
        User $user,
        string $rawHost,
        ?int $workspaceId = null,
        DnsVerificationMethod $method = DnsVerificationMethod::Txt,
        string $scheme = 'https',
    ): Domain {
        if (! $this->features->enabled(Feature::CustomDomains)) {
            throw ValidationException::withMessages([
                'host' => 'Custom domains are currently disabled by the administrator.',
            ]);
        }

        $this->entitlements->assertFeatureEnabled($user->id, $workspaceId, PlanFeature::CustomDomains);
        $this->entitlements->assertWithinQuota(
            $user->id,
            $workspaceId,
            PlanQuota::CustomDomains,
            Domain::query()->where('user_id', $user->id)->where('is_system', false)->count(),
        );

        $host = Domain::normalizeHost($rawHost);

        if ($host === '' || ! str_contains($host, '.') || preg_match('/^[a-z0-9.-]{4,253}$/', $host) !== 1) {
            throw ValidationException::withMessages([
                'host' => 'Please enter a valid domain name (e.g. go.yourdomain.com).',
            ]);
        }

        if (Domain::query()->where('host', $host)->exists()) {
            throw ValidationException::withMessages([
                'host' => 'This domain is already registered on the platform.',
            ]);
        }

        return Domain::query()->create([
            'host' => $host,
            'scheme' => in_array(strtolower($scheme), ['http', 'https'], true) ? strtolower($scheme) : 'https',
            'is_system' => false,
            'is_default' => false,
            'status' => DomainStatus::PendingVerification,
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'verification_token' => 'jph-verify-'.Str::lower(Str::random(32)),
            'verification_method' => $method,
        ]);
    }
}

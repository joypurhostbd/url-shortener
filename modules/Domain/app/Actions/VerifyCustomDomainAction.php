<?php

declare(strict_types=1);

namespace Modules\Domain\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Domain\Contracts\DnsVerifier;
use Modules\Domain\Enums\DnsVerificationMethod;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;

final class VerifyCustomDomainAction
{
    public function __construct(
        private readonly DnsVerifier $dns,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, string $publicId): Domain
    {
        $domain = Domain::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($actor)->authorize('update', $domain);

        $token = (string) $domain->verification_token;
        $txtHost = '_joypurhost-verify.'.$domain->host;
        $cnameTarget = (string) config('domain.default_host', 'localhost');

        $verified = match ($domain->verification_method) {
            DnsVerificationMethod::Cname => $this->dns->hasCnameTarget($domain->host, $cnameTarget),
            DnsVerificationMethod::Txt => $token !== '' && $this->dns->hasTxtRecord($txtHost, $token),
        };

        if ($verified) {
            $domain->update([
                'status' => DomainStatus::Active,
                'verified_at' => now(),
                'last_checked_at' => now(),
                'verification_error' => null,
            ]);
        } else {
            $domain->update([
                'last_checked_at' => now(),
                'verification_error' => $domain->verification_method === DnsVerificationMethod::Cname
                    ? "CNAME record for {$domain->host} does not point to {$cnameTarget}."
                    : "TXT record at {$txtHost} matching verification token was not found.",
            ]);
        }

        return $domain->refresh();
    }
}

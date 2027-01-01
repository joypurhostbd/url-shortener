<?php

declare(strict_types=1);

namespace Modules\Domain\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Domain\Actions\AddCustomDomainAction;
use Modules\Domain\Actions\DeleteCustomDomainAction;
use Modules\Domain\Actions\VerifyCustomDomainAction;
use Modules\Domain\Enums\DnsVerificationMethod;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Team\Contracts\WorkspaceContext;

class CustomDomainManager extends Component
{
    public string $host = '';

    public string $scheme = 'https';

    public string $verification_method = 'txt';

    public ?string $flashMessage = null;

    public function addDomain(AddCustomDomainAction $adder, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $this->validate([
            'host' => ['required', 'string', 'max:253'],
            'scheme' => ['required', 'in:http,https'],
            'verification_method' => ['required', 'in:txt,cname'],
        ]);

        $adder->execute(
            user: $user,
            rawHost: $this->host,
            workspaceId: $workspace->id,
            method: DnsVerificationMethod::from($this->verification_method),
            scheme: $this->scheme,
        );

        $this->host = '';
        $this->flashMessage = 'Custom domain added. Configure the DNS record below and click Verify DNS.';
    }

    public function verifyDomain(string $publicId, VerifyCustomDomainAction $verifier): void
    {
        $domain = $verifier->execute($this->authenticatedUser(), $publicId);

        $this->flashMessage = $domain->status === DomainStatus::Active
            ? "Domain {$domain->host} verified and activated!"
            : ($domain->verification_error ?? 'DNS verification failed.');
    }

    public function deleteDomain(string $publicId, DeleteCustomDomainAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Custom domain removed.';
    }

    public function render(WorkspaceContext $context): View
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $domains = Domain::query()
            ->where('is_system', false)
            ->where(static function ($query) use ($user, $workspace): void {
                $query->where('user_id', $user->id)
                    ->orWhere('workspace_id', $workspace->id);
            })
            ->latest('id')
            ->get();

        return view('domain::livewire.custom-domain-manager', [
            'domains' => $domains,
            'cnameTarget' => (string) config('domain.default_host', 'localhost'),
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}

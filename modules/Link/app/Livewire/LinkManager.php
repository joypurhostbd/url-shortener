<?php

declare(strict_types=1);

namespace Modules\Link\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\DeleteShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;
use Modules\Link\Models\Link;

class LinkManager extends Component
{
    use WithPagination;

    public string $original_url = '';

    public string $custom_slug = '';

    public string $title = '';

    public ?int $domain_id = null;

    public int $redirect_type = 302;

    public string $password = '';

    public string $expires_at = '';

    public string $max_clicks = '';

    public string $search = '';

    public string $statusFilter = '';

    public ?string $editingPublicId = null;

    public string $edit_original_url = '';

    public string $edit_title = '';

    public string $edit_status = 'active';

    public int $edit_redirect_type = 302;

    public string $edit_password = '';

    public bool $edit_clear_password = false;

    public string $edit_expires_at = '';

    public string $edit_max_clicks = '';

    public ?string $flashMessage = null;

    public function mount(DomainResolver $domains): void
    {
        $this->domain_id = $domains->defaultDomain()->id;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function createLink(CreateShortLinkAction $creator): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'original_url' => ['required', 'string', 'max:2048'],
            'custom_slug' => ['nullable', 'string', 'max:128'],
            'title' => ['nullable', 'string', 'max:255'],
            'domain_id' => ['nullable', 'integer'],
            'redirect_type' => ['required', 'in:301,302'],
            'password' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
        ]);

        $creator->execute(new CreateLinkData(
            originalUrl: $this->original_url,
            userId: $user->id,
            domainId: $this->domain_id,
            customSlug: $this->custom_slug !== '' ? $this->custom_slug : null,
            title: $this->title !== '' ? $this->title : null,
            redirectType: RedirectType::tryFrom($this->redirect_type) ?? RedirectType::Temporary,
            password: $this->password !== '' ? $this->password : null,
            expiresAt: $this->expires_at !== '' ? Carbon::parse($this->expires_at) : null,
            maxClicks: $this->max_clicks !== '' ? (int) $this->max_clicks : null,
        ));

        $this->reset(['original_url', 'custom_slug', 'title', 'password', 'expires_at', 'max_clicks']);
        $this->redirect_type = RedirectType::Temporary->value;
        $this->flashMessage = 'Short link created successfully.';
    }

    public function startEdit(string $publicId): void
    {
        $user = $this->authenticatedUser();

        $link = Link::query()
            ->where('public_id', $publicId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->editingPublicId = $link->public_id;
        $this->edit_original_url = $link->original_url;
        $this->edit_title = $link->title ?? '';
        $this->edit_status = $link->status->value;
        $this->edit_redirect_type = $link->redirect_type->value;
        $this->edit_password = '';
        $this->edit_clear_password = false;
        $this->edit_expires_at = $link->expires_at?->format('Y-m-d\TH:i') ?? '';
        $this->edit_max_clicks = $link->max_clicks !== null ? (string) $link->max_clicks : '';
    }

    public function cancelEdit(): void
    {
        $this->editingPublicId = null;
    }

    public function saveEdit(UpdateShortLinkAction $updater): void
    {
        if ($this->editingPublicId === null) {
            return;
        }

        $user = $this->authenticatedUser();

        $this->validate([
            'edit_original_url' => ['required', 'string', 'max:2048'],
            'edit_title' => ['nullable', 'string', 'max:255'],
            'edit_status' => ['required', 'in:active,disabled,archived'],
            'edit_redirect_type' => ['required', 'in:301,302'],
            'edit_password' => ['nullable', 'string', 'max:255'],
            'edit_expires_at' => ['nullable', 'date'],
            'edit_max_clicks' => ['nullable', 'integer', 'min:1'],
        ]);

        $updater->execute($user, $this->editingPublicId, new UpdateLinkData(
            originalUrl: $this->edit_original_url,
            title: $this->edit_title !== '' ? $this->edit_title : null,
            status: LinkStatus::tryFrom($this->edit_status) ?? LinkStatus::Active,
            redirectType: RedirectType::tryFrom($this->edit_redirect_type) ?? RedirectType::Temporary,
            password: $this->edit_password !== '' ? $this->edit_password : null,
            clearPassword: $this->edit_clear_password,
            expiresAt: $this->edit_expires_at !== '' ? Carbon::parse($this->edit_expires_at) : null,
            maxClicks: $this->edit_max_clicks !== '' ? (int) $this->edit_max_clicks : null,
        ));

        $this->editingPublicId = null;
        $this->flashMessage = 'Short link updated.';
    }

    public function toggleStatus(string $publicId, UpdateShortLinkAction $updater): void
    {
        $user = $this->authenticatedUser();

        $link = Link::query()
            ->where('public_id', $publicId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $nextStatus = $link->status === LinkStatus::Active
            ? LinkStatus::Disabled
            : LinkStatus::Active;

        $updater->execute($user, $link->public_id, new UpdateLinkData(
            originalUrl: $link->original_url,
            title: $link->title,
            status: $nextStatus,
            redirectType: $link->redirect_type,
            expiresAt: $link->expires_at,
            maxClicks: $link->max_clicks,
        ));
    }

    public function deleteLink(string $publicId, DeleteShortLinkAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Short link deleted.';
    }

    public function render(DomainResolver $domains): View
    {
        $user = $this->authenticatedUser();
        $systemDomains = $domains->activeSystemDomains();
        $defaultDomain = $domains->defaultDomain();

        /** @var array<int, DomainData> $domainMap */
        $domainMap = [];

        foreach ($systemDomains as $domain) {
            $domainMap[$domain->id] = $domain;
        }

        $links = Link::query()
            ->where('user_id', $user->id)
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function ($sub) use ($term): void {
                    $sub->where('slug', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('original_url', 'like', $term);
                });
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest('id')
            ->paginate(12);

        $totalLinks = Link::query()->where('user_id', $user->id)->count();
        $totalClicks = (int) Link::query()->where('user_id', $user->id)->sum('clicks_count');
        $activeLinks = Link::query()->where('user_id', $user->id)->where('status', LinkStatus::Active->value)->count();

        return view('link::livewire.link-manager', [
            'links' => $links,
            'systemDomains' => $systemDomains,
            'domainMap' => $domainMap,
            'defaultDomain' => $defaultDomain,
            'totalLinks' => $totalLinks,
            'totalClicks' => $totalClicks,
            'activeLinks' => $activeLinks,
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

<?php

declare(strict_types=1);

namespace Modules\Link\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Core\Concerns\ResolvesAuthenticatedUser;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\DeleteShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\TargetingRuleData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;
use Modules\Link\Enums\TargetingRuleType;
use Modules\Link\Models\Link;
use Modules\Pixel\Contracts\PixelResolver;
use Modules\Splash\Contracts\SplashResolver;
use Modules\Team\Contracts\WorkspaceContext;

class LinkManager extends Component
{
    use ResolvesAuthenticatedUser;
    use WithPagination;

    public string $original_url = '';

    public string $custom_slug = '';

    public string $title = '';

    public ?int $domain_id = null;

    public int $redirect_type = 302;

    public string $password = '';

    public string $expires_at = '';

    public string $max_clicks = '';

    public string $utm_source = '';

    public string $utm_medium = '';

    public string $utm_campaign = '';

    public string $utm_term = '';

    public string $utm_content = '';

    public string $custom_param_key = '';

    public string $custom_param_value = '';

    public string $target_rule_type = '';

    public string $target_country = '';

    public string $target_region = '';

    public string $target_device = '';

    public string $target_url = '';

    public string $splash_page_id = '';

    public bool $auto_media_splash = false;

    /** @var list<string> */
    public array $selected_pixels = [];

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

    public function createLink(
        CreateShortLinkAction $creator,
        WorkspaceContext $workspaces,
        SplashResolver $splashes,
        PixelResolver $pixels,
    ): void {
        $user = $this->authenticatedUser();
        $workspace = $workspaces->currentFor($user);

        $this->validate([
            'original_url' => ['required', 'string', 'max:2048'],
            'custom_slug' => ['nullable', 'string', 'max:128'],
            'title' => ['nullable', 'string', 'max:255'],
            'domain_id' => ['nullable', 'integer'],
            'redirect_type' => ['required', 'in:301,302'],
            'password' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
            'utm_source' => ['nullable', 'string', 'max:120'],
            'utm_medium' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:120'],
            'utm_term' => ['nullable', 'string', 'max:120'],
            'utm_content' => ['nullable', 'string', 'max:120'],
            'custom_param_key' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'custom_param_value' => ['nullable', 'string', 'max:255'],
            'target_rule_type' => ['nullable', 'in:geo,device'],
            'target_country' => ['nullable', 'string', 'size:2'],
            'target_region' => ['nullable', 'string', 'max:80'],
            'target_device' => ['nullable', 'in:desktop,mobile,tablet,bot,other'],
            'target_url' => ['nullable', 'url', 'max:2048'],
            'splash_page_id' => ['nullable', 'integer'],
            'auto_media_splash' => ['boolean'],
            'selected_pixels' => ['array'],
            'selected_pixels.*' => ['integer'],
        ]);

        /** @var array<string, string> $customParams */
        $customParams = [];
        foreach ([
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
            'utm_term' => $this->utm_term,
            'utm_content' => $this->utm_content,
        ] as $key => $val) {
            $trimmed = trim($val);
            if ($trimmed !== '') {
                $customParams[$key] = $trimmed;
            }
        }

        if (trim($this->custom_param_key) !== '' && trim($this->custom_param_value) !== '') {
            $customParams[trim($this->custom_param_key)] = trim($this->custom_param_value);
        }

        /** @var list<TargetingRuleData> $targetingRules */
        $targetingRules = [];
        $ruleType = TargetingRuleType::tryFrom($this->target_rule_type);
        if ($ruleType !== null && trim($this->target_url) !== '') {
            $targetingRules[] = new TargetingRuleData(
                ruleType: $ruleType,
                destinationUrl: trim($this->target_url),
                countryCode: $ruleType === TargetingRuleType::Geo && trim($this->target_country) !== ''
                    ? strtoupper(trim($this->target_country))
                    : null,
                region: $ruleType === TargetingRuleType::Geo && trim($this->target_region) !== ''
                    ? trim($this->target_region)
                    : null,
                deviceType: $ruleType === TargetingRuleType::Device && trim($this->target_device) !== ''
                    ? trim($this->target_device)
                    : null,
                priority: 1,
            );
        }

        $allowedSplashIds = array_map(
            static fn ($splash): int => $splash->id,
            $splashes->availableForUser($user->id, $workspace->id),
        );
        $splashPageId = $this->splash_page_id !== '' && in_array((int) $this->splash_page_id, $allowedSplashIds, true)
            ? (int) $this->splash_page_id
            : null;

        $allowedPixelIds = array_map(
            static fn ($pixel): int => $pixel->id,
            $pixels->availableForUser($user->id, $workspace->id),
        );
        $pixelIds = array_values(array_intersect(
            array_map(static fn (string $id): int => (int) $id, $this->selected_pixels),
            $allowedPixelIds,
        ));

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
            workspaceId: $workspace->id,
            customParams: $customParams,
            splashPageId: $splashPageId,
            autoMediaSplash: $this->auto_media_splash,
            pixelIds: $pixelIds,
            targetingRules: $targetingRules,
        ));

        $this->reset([
            'original_url',
            'custom_slug',
            'title',
            'password',
            'expires_at',
            'max_clicks',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
            'custom_param_key',
            'custom_param_value',
            'target_rule_type',
            'target_country',
            'target_region',
            'target_device',
            'target_url',
            'splash_page_id',
            'auto_media_splash',
            'selected_pixels',
        ]);
        $this->redirect_type = RedirectType::Temporary->value;
        $this->flashMessage = 'Short link created successfully.';
    }

    public function startEdit(string $publicId): void
    {
        $user = $this->authenticatedUser();

        $link = Link::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        Gate::forUser($user)->authorize('update', $link);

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
            ->firstOrFail();

        Gate::forUser($user)->authorize('update', $link);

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

    public function render(
        DomainResolver $domains,
        WorkspaceContext $workspaces,
        SplashResolver $splashes,
        PixelResolver $pixels,
    ): View {
        $user = $this->authenticatedUser();
        $workspace = $workspaces->currentFor($user);
        $availableDomains = $domains->availableForUser($user->id, $workspace->id);
        $defaultDomain = $domains->defaultDomain();

        /** @var array<int, DomainData> $domainMap */
        $domainMap = [];

        foreach ($availableDomains as $domain) {
            $domainMap[$domain->id] = $domain;
        }

        $scopeQuery = static function ($query) use ($user, $workspace): void {
            $query->where('user_id', $user->id)
                ->orWhere('workspace_id', $workspace->id);
        };

        $links = Link::query()
            ->where($scopeQuery)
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

        $stats = Link::query()
            ->where($scopeQuery)
            ->selectRaw(
                'COUNT(*) as total_links, COALESCE(SUM(clicks_count), 0) as total_clicks, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active_links',
                [LinkStatus::Active->value],
            )
            ->first();

        $totalLinks = $stats !== null ? (int) $stats->getAttribute('total_links') : 0;
        $totalClicks = $stats !== null ? (int) $stats->getAttribute('total_clicks') : 0;
        $activeLinks = $stats !== null ? (int) $stats->getAttribute('active_links') : 0;

        return view('link::livewire.link-manager', [
            'links' => $links,
            'availableDomains' => $availableDomains,
            'domainMap' => $domainMap,
            'defaultDomain' => $defaultDomain,
            'currentWorkspace' => $workspace,
            'availableSplashes' => $splashes->availableForUser($user->id, $workspace->id),
            'availablePixels' => $pixels->availableForUser($user->id, $workspace->id),
            'totalLinks' => $totalLinks,
            'totalClicks' => $totalClicks,
            'activeLinks' => $activeLinks,
        ]);
    }
}

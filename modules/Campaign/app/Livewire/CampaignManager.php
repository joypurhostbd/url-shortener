<?php

declare(strict_types=1);

namespace Modules\Campaign\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Modules\Campaign\Actions\AttachLinkToCampaignAction;
use Modules\Campaign\Actions\CreateCampaignAction;
use Modules\Campaign\Enums\RotatorMode;
use Modules\Campaign\Models\Campaign;
use Modules\Campaign\Models\CampaignLink;
use Modules\Link\Contracts\LinkRepository;
use Modules\Team\Contracts\WorkspaceContext;

class CampaignManager extends Component
{
    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public bool $is_public = true;

    public bool $rotator_enabled = true;

    public string $rotator_mode = 'sequential';

    public ?int $selected_campaign_id = null;

    public ?int $attach_link_id = null;

    public int $attach_weight = 1;

    public ?string $flashMessage = null;

    public function createCampaign(CreateCampaignAction $creator, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'rotator_mode' => ['required', 'in:sequential,weighted'],
        ]);

        $campaign = $creator->execute(
            user: $user,
            name: $this->name,
            slug: $this->slug,
            description: $this->description !== '' ? $this->description : null,
            isPublic: $this->is_public,
            rotatorEnabled: $this->rotator_enabled,
            rotatorMode: RotatorMode::from($this->rotator_mode),
            workspaceId: $workspace->id,
        );

        $this->selected_campaign_id = $campaign->id;
        $this->reset(['name', 'slug', 'description']);
        $this->flashMessage = 'Campaign created.';
    }

    public function attachLink(AttachLinkToCampaignAction $attacher): void
    {
        if ($this->selected_campaign_id === null || $this->attach_link_id === null) {
            return;
        }

        $campaign = Campaign::query()->findOrFail($this->selected_campaign_id);
        $attacher->execute($this->authenticatedUser(), $campaign, $this->attach_link_id, $this->attach_weight);

        $this->attach_link_id = null;
        $this->attach_weight = 1;
        $this->flashMessage = 'Link attached to campaign.';
    }

    public function detachLink(int $campaignId, int $linkId): void
    {
        $campaign = Campaign::query()->findOrFail($campaignId);
        Gate::forUser($this->authenticatedUser())->authorize('update', $campaign);

        CampaignLink::query()
            ->where('campaign_id', $campaign->id)
            ->where('link_id', $linkId)
            ->delete();
    }

    public function deleteCampaign(string $publicId): void
    {
        $campaign = Campaign::query()->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($this->authenticatedUser())->authorize('delete', $campaign);
        $campaign->delete();
        $this->flashMessage = 'Campaign deleted.';
    }

    public function render(WorkspaceContext $context, LinkRepository $links): View
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $campaigns = Campaign::query()
            ->with('items')
            ->where(static function ($query) use ($user, $workspace): void {
                $query->where('user_id', $user->id)
                    ->orWhere('workspace_id', $workspace->id);
            })
            ->latest('id')
            ->get();

        $availableLinks = $links->forUserOrWorkspace($user->id, $workspace->id);

        return view('campaign::livewire.campaign-manager', [
            'campaigns' => $campaigns,
            'availableLinks' => $availableLinks,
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

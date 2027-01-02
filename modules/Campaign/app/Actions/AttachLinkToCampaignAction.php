<?php

declare(strict_types=1);

namespace Modules\Campaign\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Campaign\Models\Campaign;
use Modules\Campaign\Models\CampaignLink;
use Modules\Link\Contracts\LinkRepository;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class AttachLinkToCampaignAction
{
    public function __construct(
        private readonly LinkRepository $links,
        private readonly WorkspaceContext $workspaces,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, Campaign $campaign, int $linkId, int $weight = 1): CampaignLink
    {
        Gate::forUser($actor)->authorize('update', $campaign);

        $found = $this->links->findManyByIds([$linkId]);
        $link = $found[0] ?? null;

        $canAttachLink = $link !== null && (
            $actor->hasAnyRole(RoleName::adminPanelRoles())
            || $link->userId === $actor->id
            || ($link->workspaceId !== null && $this->workspaces->canPerform($actor, $link->workspaceId, WorkspacePermission::View))
        );

        if (! $canAttachLink) {
            throw new AuthorizationException('You are not authorized to attach this link to the campaign.');
        }

        $maxOrder = (int) CampaignLink::query()->where('campaign_id', $campaign->id)->max('sort_order');

        return CampaignLink::query()->updateOrCreate(
            [
                'campaign_id' => $campaign->id,
                'link_id' => $linkId,
            ],
            [
                'weight' => max(1, min(100, $weight)),
                'sort_order' => $maxOrder + 1,
            ],
        );
    }
}

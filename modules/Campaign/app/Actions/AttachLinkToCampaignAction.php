<?php

declare(strict_types=1);

namespace Modules\Campaign\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Campaign\Models\Campaign;
use Modules\Campaign\Models\CampaignLink;

final class AttachLinkToCampaignAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, Campaign $campaign, int $linkId, int $weight = 1): CampaignLink
    {
        Gate::forUser($actor)->authorize('update', $campaign);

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

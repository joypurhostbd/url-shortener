<?php

declare(strict_types=1);

namespace Modules\Campaign\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Campaign\Models\Campaign;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Enums\LinkStatus;

final class CampaignHubController extends Controller
{
    public function __invoke(
        Request $request,
        string $slug,
        LinkRepository $links,
        DomainResolver $domains,
        AnalyticsRecorder $analytics,
    ): View {
        $campaign = Campaign::query()
            ->where('slug', strtolower($slug))
            ->where('is_public', true)
            ->with('items')
            ->firstOrFail();

        Campaign::query()->whereKey($campaign->id)->increment('views_count');

        $analytics->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::Campaign,
            subjectId: $campaign->id,
            ownerUserId: $campaign->user_id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            referer: $request->headers->get('referer'),
            occurredAtIso: now()->toIso8601String(),
        ));

        $linkIds = array_values(array_map(static fn ($i): int => (int) $i->link_id, $campaign->items->all()));
        $resolved = $links->findManyByIds($linkIds);
        $defaultDomain = $domains->defaultDomain();

        $cards = [];
        foreach ($resolved as $link) {
            if ($link->status !== LinkStatus::Active) {
                continue;
            }
            $domain = $domains->resolveById($link->domainId) ?? $defaultDomain;
            $cards[] = [
                'title' => $link->title ?: $link->slug,
                'short_url' => $link->shortUrl($domain),
                'original_url' => $link->originalUrl,
                'clicks_count' => $link->clicksCount,
            ];
        }

        return view('campaign::hub', [
            'campaign' => $campaign,
            'cards' => $cards,
        ]);
    }
}

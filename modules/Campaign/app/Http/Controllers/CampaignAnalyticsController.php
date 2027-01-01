<?php

declare(strict_types=1);

namespace Modules\Campaign\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Support\CsvExportResponder;
use Modules\Campaign\Models\Campaign;
use Modules\Link\Contracts\LinkRepository;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CampaignAnalyticsController extends Controller
{
    public function show(string $publicId, LinkRepository $links): View
    {
        $campaign = Campaign::query()->where('public_id', $publicId)->with('items')->firstOrFail();

        Gate::authorize('view', $campaign);

        $linkIds = array_values(array_map(static fn ($i): int => (int) $i->link_id, $campaign->items->all()));
        $campaignLinks = $links->findManyByIds($linkIds);
        $aggregatedClicks = array_sum(array_map(static fn ($l): int => $l->clicksCount, $campaignLinks));

        return view('campaign::analytics', [
            'campaign' => $campaign,
            'aggregatedClicks' => $aggregatedClicks,
            'linkCount' => count($campaignLinks),
            'exportUrl' => route('campaigns.analytics.export', ['publicId' => $campaign->public_id]),
        ]);
    }

    public function export(Request $request, string $publicId, CsvExportResponder $exporter): StreamedResponse
    {
        $campaign = Campaign::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $campaign);

        $days = (int) $request->integer('days', 30);

        return $exporter->download(
            subjectType: AnalyticsSubjectType::Campaign,
            subjectId: $campaign->id,
            filenamePrefix: 'campaign-'.$campaign->slug,
            days: $days,
        );
    }
}

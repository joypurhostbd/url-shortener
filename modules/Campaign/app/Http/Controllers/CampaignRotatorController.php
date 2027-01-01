<?php

declare(strict_types=1);

namespace Modules\Campaign\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Campaign\Actions\ResolveRotatorAction;
use Modules\Campaign\Models\Campaign;
use Modules\Domain\Contracts\DomainResolver;

final class CampaignRotatorController extends Controller
{
    public function __invoke(
        Request $request,
        string $slug,
        ResolveRotatorAction $rotator,
        DomainResolver $domains,
        AnalyticsRecorder $analytics,
    ): RedirectResponse {
        $campaign = Campaign::query()
            ->where('slug', strtolower($slug))
            ->where('rotator_enabled', true)
            ->firstOrFail();

        $selected = $rotator->execute($campaign);

        if ($selected === null) {
            abort(404, 'No active links available in this rotator campaign.');
        }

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

        $domain = $domains->resolveById($selected->domainId) ?? $domains->defaultDomain();

        return redirect()->to($selected->shortUrl($domain), 302);
    }
}

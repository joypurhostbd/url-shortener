<?php

declare(strict_types=1);

namespace Modules\BioPage\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\BioPage\Models\BioBlock;
use Modules\BioPage\Models\BioPage;

final class PublicBioController extends Controller
{
    public function show(Request $request, string $slug, AnalyticsRecorder $analytics): View
    {
        $page = BioPage::query()
            ->where('slug', strtolower($slug))
            ->where('is_published', true)
            ->with(['blocks' => static fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->firstOrFail();

        BioPage::query()
            ->whereKey($page->id)
            ->increment('views_count', 1, ['last_viewed_at' => now()]);

        $analytics->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::BioPage,
            subjectId: $page->id,
            ownerUserId: $page->user_id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            referer: $request->headers->get('referer'),
            occurredAtIso: now()->toIso8601String(),
        ));

        return view('biopage::public', [
            'page' => $page,
            'theme' => $page->themeData(),
        ]);
    }

    public function outbound(
        Request $request,
        string $slug,
        string $blockPublicId,
        AnalyticsRecorder $analytics,
    ): RedirectResponse {
        $page = BioPage::query()
            ->where('slug', strtolower($slug))
            ->where('is_published', true)
            ->firstOrFail();

        $block = BioBlock::query()
            ->where('bio_page_id', $page->id)
            ->where('public_id', $blockPublicId)
            ->where('is_active', true)
            ->firstOrFail();

        $url = trim((string) ($block->data['url'] ?? ''));

        if (! $block->type->hasTrackedUrl() || $url === '') {
            abort(404);
        }

        BioBlock::query()->whereKey($block->id)->increment('clicks_count');

        $analytics->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::BioPage,
            subjectId: $page->id,
            ownerUserId: $page->user_id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            referer: $request->headers->get('referer'),
            occurredAtIso: now()->toIso8601String(),
        ));

        return redirect()->away($url, 302);
    }
}

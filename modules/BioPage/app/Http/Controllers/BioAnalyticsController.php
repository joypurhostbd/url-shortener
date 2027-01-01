<?php

declare(strict_types=1);

namespace Modules\BioPage\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Support\CsvExportResponder;
use Modules\BioPage\Models\BioPage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BioAnalyticsController extends Controller
{
    public function show(string $publicId): View
    {
        $page = BioPage::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $page);

        return view('biopage::analytics', [
            'page' => $page,
            'exportUrl' => route('bio.analytics.export', ['publicId' => $page->public_id]),
        ]);
    }

    public function export(Request $request, string $publicId, CsvExportResponder $exporter): StreamedResponse
    {
        $page = BioPage::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $page);

        $days = (int) $request->integer('days', 30);

        return $exporter->download(
            subjectType: AnalyticsSubjectType::BioPage,
            subjectId: $page->id,
            filenamePrefix: 'bio-'.$page->slug,
            days: $days,
        );
    }
}

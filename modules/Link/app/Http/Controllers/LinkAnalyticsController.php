<?php

declare(strict_types=1);

namespace Modules\Link\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Support\CsvExportResponder;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Models\Link;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LinkAnalyticsController extends Controller
{
    public function show(string $publicId, DomainResolver $domains): View
    {
        $link = Link::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $link);

        $domain = $domains->resolveById($link->domain_id) ?? $domains->defaultDomain();

        return view('link::analytics', [
            'link' => $link,
            'shortUrl' => $domain->shortUrl($link->slug),
            'exportUrl' => route('links.analytics.export', ['publicId' => $link->public_id]),
        ]);
    }

    public function export(Request $request, string $publicId, CsvExportResponder $exporter): StreamedResponse
    {
        $link = Link::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $link);

        $days = (int) $request->integer('days', 30);

        return $exporter->download(
            subjectType: AnalyticsSubjectType::Link,
            subjectId: $link->id,
            filenamePrefix: 'link-'.$link->slug,
            days: $days,
        );
    }
}

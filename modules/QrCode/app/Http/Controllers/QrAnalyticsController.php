<?php

declare(strict_types=1);

namespace Modules\QrCode\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Support\CsvExportResponder;
use Modules\QrCode\Models\QrCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class QrAnalyticsController extends Controller
{
    public function show(string $publicId): View
    {
        $qrCode = QrCode::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $qrCode);

        return view('qrcode::analytics', [
            'qrCode' => $qrCode,
            'exportUrl' => route('qr.analytics.export', ['publicId' => $qrCode->public_id]),
        ]);
    }

    public function export(Request $request, string $publicId, CsvExportResponder $exporter): StreamedResponse
    {
        $qrCode = QrCode::query()->where('public_id', $publicId)->firstOrFail();

        Gate::authorize('view', $qrCode);

        $days = (int) $request->integer('days', 30);

        return $exporter->download(
            subjectType: AnalyticsSubjectType::QrCode,
            subjectId: $qrCode->id,
            filenamePrefix: 'qr-'.$qrCode->public_id,
            days: $days,
        );
    }
}

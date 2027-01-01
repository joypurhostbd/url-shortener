<?php

declare(strict_types=1);

namespace Modules\QrCode\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Enums\QrType;
use Modules\QrCode\Models\QrCode;
use Modules\QrCode\Services\QrContentResolver;

final class QrScanController extends Controller
{
    public function __invoke(
        Request $request,
        string $publicId,
        AnalyticsRecorder $analytics,
        QrRenderer $renderer,
        QrContentResolver $resolver,
    ): RedirectResponse|View {
        $qrCode = QrCode::query()->where('public_id', $publicId)->firstOrFail();

        if (! $qrCode->is_public && ! $qrCode->is_dynamic) {
            abort(404);
        }

        QrCode::query()
            ->whereKey($qrCode->id)
            ->increment('scans_count', 1, ['last_scanned_at' => now()]);

        $analytics->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::QrCode,
            subjectId: $qrCode->id,
            ownerUserId: $qrCode->user_id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            referer: $request->headers->get('referer'),
            occurredAtIso: now()->toIso8601String(),
        ));

        if ($qrCode->type === QrType::Url && $qrCode->is_dynamic && isset($qrCode->payload['url']) && is_string($qrCode->payload['url'])) {
            return redirect()->away($qrCode->payload['url'], 302);
        }

        $svg = $renderer->renderSvg(
            data: $resolver->encodedContent($qrCode),
            style: $qrCode->styleData(),
            logoAbsolutePath: $resolver->logoAbsolutePath($qrCode),
        );

        return view('qrcode::share', [
            'qrCode' => $qrCode,
            'svg' => $svg,
        ]);
    }
}

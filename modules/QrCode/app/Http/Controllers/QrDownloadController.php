<?php

declare(strict_types=1);

namespace Modules\QrCode\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Models\QrCode;
use Modules\QrCode\Services\QrContentResolver;

final class QrDownloadController extends Controller
{
    public function __invoke(
        string $publicId,
        string $format,
        QrRenderer $renderer,
        QrContentResolver $resolver,
    ): Response {
        $qrCode = QrCode::query()->where('public_id', $publicId)->firstOrFail();

        if (! $qrCode->is_public) {
            Gate::authorize('view', $qrCode);
        }

        $normalizedFormat = strtolower($format);

        if (! in_array($normalizedFormat, ['svg', 'png'], true)) {
            abort(404);
        }

        $data = $resolver->encodedContent($qrCode);
        $style = $qrCode->styleData();
        $logo = $resolver->logoAbsolutePath($qrCode);

        $safeFilename = (preg_replace('/[^A-Za-z0-9_-]/', '-', $qrCode->name) ?: 'qr-code').'.'.$normalizedFormat;

        if ($normalizedFormat === 'svg') {
            return response($renderer->renderSvg($data, $style, $logo), 200, [
                'Content-Type' => 'image/svg+xml',
                'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            ]);
        }

        return response($renderer->renderPng($data, $style, $logo), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
        ]);
    }
}

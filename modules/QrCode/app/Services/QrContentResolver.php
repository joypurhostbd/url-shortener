<?php

declare(strict_types=1);

namespace Modules\QrCode\Services;

use Illuminate\Support\Facades\Storage;
use Modules\QrCode\Models\QrCode;

final class QrContentResolver
{
    public function __construct(
        private readonly QrPayloadBuilder $payloadBuilder,
    ) {}

    public function encodedContent(QrCode $qrCode): string
    {
        if ($qrCode->is_dynamic) {
            return route('qr.scan', ['publicId' => $qrCode->public_id]);
        }

        return $this->payloadBuilder->build($qrCode->type, $qrCode->payload);
    }

    public function logoAbsolutePath(QrCode $qrCode): ?string
    {
        if ($qrCode->logo_path === null || $qrCode->logo_path === '') {
            return null;
        }

        $disk = (string) config('qrcode.logo_disk', 'public');

        if (! Storage::disk($disk)->exists($qrCode->logo_path)) {
            return null;
        }

        return Storage::disk($disk)->path($qrCode->logo_path);
    }
}

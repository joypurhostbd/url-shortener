<?php

declare(strict_types=1);

return [
    'name' => 'QrCode',

    'default_size' => (int) env('QR_DEFAULT_SIZE', 320),
    'min_size' => 128,
    'max_size' => 1024,
    'default_margin' => 12,
    'logo_disk' => env('QR_LOGO_DISK', 'public'),
    'logo_directory' => 'qr-logos',
    'logo_max_kb' => 512,
];

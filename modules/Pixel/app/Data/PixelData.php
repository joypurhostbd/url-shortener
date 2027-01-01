<?php

declare(strict_types=1);

namespace Modules\Pixel\Data;

use Modules\Pixel\Enums\PixelProvider;

final readonly class PixelData
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $name,
        public PixelProvider $provider,
        public string $pixelId,
        public bool $isActive,
    ) {}
}

<?php

declare(strict_types=1);

namespace Modules\Splash\Data;

use Modules\Splash\Enums\OverlayType;
use Modules\Splash\Enums\SplashKind;

final readonly class SplashPageData
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        public int $id,
        public string $publicId,
        public string $name,
        public SplashKind $kind,
        public ?OverlayType $overlayType,
        public string $headline,
        public ?string $message,
        public ?string $ctaLabel,
        public ?string $ctaUrl,
        public int $countdownSeconds,
        public string $brandColor,
        public array $config = [],
    ) {}
}

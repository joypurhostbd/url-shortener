<?php

declare(strict_types=1);

namespace Modules\Splash\Data;

final readonly class MediaEmbedData
{
    public function __construct(
        public string $provider,
        public string $embedUrl,
        public string $originalUrl,
    ) {}
}

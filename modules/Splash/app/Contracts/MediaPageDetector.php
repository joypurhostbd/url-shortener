<?php

declare(strict_types=1);

namespace Modules\Splash\Contracts;

use Modules\Splash\Data\MediaEmbedData;

interface MediaPageDetector
{
    public function detect(string $url): ?MediaEmbedData;
}

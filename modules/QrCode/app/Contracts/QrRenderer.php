<?php

declare(strict_types=1);

namespace Modules\QrCode\Contracts;

use Modules\QrCode\Data\QrStyleData;

interface QrRenderer
{
    public function renderSvg(string $data, QrStyleData $style, ?string $logoAbsolutePath = null): string;

    public function renderPng(string $data, QrStyleData $style, ?string $logoAbsolutePath = null): string;
}

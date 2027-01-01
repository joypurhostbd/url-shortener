<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

final readonly class DeviceInfoData
{
    public function __construct(
        public bool $isBot,
        public string $deviceType,
        public string $osName,
        public string $browserName,
    ) {}
}

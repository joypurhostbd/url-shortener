<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use Modules\Analytics\Data\DeviceInfoData;

interface UserAgentParser
{
    public function parse(?string $userAgent): DeviceInfoData;
}

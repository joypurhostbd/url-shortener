<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use Modules\Analytics\Data\GeoLocationData;

interface GeoIpResolver
{
    public function resolve(?string $ipAddress): GeoLocationData;
}

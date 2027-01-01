<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

final readonly class GeoLocationData
{
    public function __construct(
        public ?string $countryCode = null,
        public ?string $region = null,
        public ?string $city = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use MaxMind\Db\Reader;
use Modules\Analytics\Contracts\GeoIpResolver;
use Modules\Analytics\Data\GeoLocationData;
use Throwable;

final class MaxMindGeoIpResolver implements GeoIpResolver
{
    private ?Reader $reader = null;

    private bool $initialized = false;

    public function __construct(
        private readonly string $databasePath,
    ) {}

    public function resolve(?string $ipAddress): GeoLocationData
    {
        $ip = trim((string) $ipAddress);

        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return new GeoLocationData;
        }

        $reader = $this->reader();

        if ($reader === null) {
            return new GeoLocationData;
        }

        try {
            $record = $reader->get($ip);

            if (! is_array($record)) {
                return new GeoLocationData;
            }

            $country = is_array($record['country'] ?? null) ? $record['country'] : [];
            $countryCode = isset($country['iso_code']) && is_string($country['iso_code'])
                ? strtoupper(substr($country['iso_code'], 0, 2))
                : null;

            $region = null;
            if (is_array($record['subdivisions'] ?? null) && isset($record['subdivisions'][0]['names']['en']) && is_string($record['subdivisions'][0]['names']['en'])) {
                $region = substr($record['subdivisions'][0]['names']['en'], 0, 100);
            }

            $city = null;
            if (is_array($record['city'] ?? null) && isset($record['city']['names']['en']) && is_string($record['city']['names']['en'])) {
                $city = substr($record['city']['names']['en'], 0, 100);
            }

            return new GeoLocationData(
                countryCode: $countryCode,
                region: $region,
                city: $city,
            );
        } catch (Throwable) {
            return new GeoLocationData;
        }
    }

    private function reader(): ?Reader
    {
        if ($this->initialized) {
            return $this->reader;
        }

        $this->initialized = true;

        if ($this->databasePath === '' || ! is_file($this->databasePath)) {
            return null;
        }

        try {
            $this->reader = new Reader($this->databasePath);
        } catch (Throwable) {
            $this->reader = null;
        }

        return $this->reader;
    }
}

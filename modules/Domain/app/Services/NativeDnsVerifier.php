<?php

declare(strict_types=1);

namespace Modules\Domain\Services;

use Modules\Domain\Contracts\DnsVerifier;

final class NativeDnsVerifier implements DnsVerifier
{
    public function hasTxtRecord(string $recordHost, string $expectedToken): bool
    {
        $records = @dns_get_record($recordHost, DNS_TXT);

        if (! is_array($records)) {
            return false;
        }

        foreach ($records as $record) {
            $txt = isset($record['txt']) && is_string($record['txt']) ? trim($record['txt']) : '';

            if ($txt === $expectedToken) {
                return true;
            }
        }

        return false;
    }

    public function hasCnameTarget(string $host, string $expectedTarget): bool
    {
        $records = @dns_get_record($host, DNS_CNAME);

        if (! is_array($records)) {
            return false;
        }

        $normalizedExpected = rtrim(strtolower(trim($expectedTarget)), '.');

        foreach ($records as $record) {
            $target = isset($record['target']) && is_string($record['target'])
                ? rtrim(strtolower(trim($record['target'])), '.')
                : '';

            if ($target === $normalizedExpected) {
                return true;
            }
        }

        return false;
    }
}

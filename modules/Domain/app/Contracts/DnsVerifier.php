<?php

declare(strict_types=1);

namespace Modules\Domain\Contracts;

interface DnsVerifier
{
    public function hasTxtRecord(string $recordHost, string $expectedToken): bool;

    public function hasCnameTarget(string $host, string $expectedTarget): bool;
}

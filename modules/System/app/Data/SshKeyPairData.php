<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class SshKeyPairData
{
    public function __construct(
        public string $publicKey,
        public string $privateKeyPath,
        public string $fingerprint,
        public string $type = 'ed25519',
    ) {}
}

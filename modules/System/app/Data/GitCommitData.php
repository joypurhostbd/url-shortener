<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class GitCommitData
{
    public function __construct(
        public string $hash,
        public string $shortHash,
        public string $authorName,
        public string $authorEmail,
        public string $message,
        public string $committedAt,
    ) {}
}

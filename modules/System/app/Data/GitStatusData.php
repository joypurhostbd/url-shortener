<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class GitStatusData
{
    public function __construct(
        public bool $isGitRepository,
        public string $branch,
        public string $commitHash,
        public string $shortHash,
        public string $commitMessage,
        public string $commitAuthor,
        public bool $isDirty,
        public int $dirtyFileCount,
        public ?int $behindCount = null,
    ) {}
}

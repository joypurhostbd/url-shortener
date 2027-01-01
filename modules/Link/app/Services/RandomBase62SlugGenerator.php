<?php

declare(strict_types=1);

namespace Modules\Link\Services;

use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Contracts\SlugGenerator;
use RuntimeException;

final class RandomBase62SlugGenerator implements SlugGenerator
{
    /**
     * @param  list<string>  $reservedSlugs
     */
    public function __construct(
        private readonly LinkRepository $links,
        private readonly string $alphabet,
        private readonly int $defaultLength,
        private readonly int $maxAttempts,
        private readonly array $reservedSlugs,
    ) {}

    public function generate(int $domainId, ?int $length = null): string
    {
        $targetLength = max(4, $length ?? $this->defaultLength);
        $alphabetLength = strlen($this->alphabet);

        for ($attempt = 0; $attempt < $this->maxAttempts; $attempt++) {
            $currentLength = $attempt >= (int) ($this->maxAttempts / 2)
                ? $targetLength + 1
                : $targetLength;

            $candidate = '';

            for ($i = 0; $i < $currentLength; $i++) {
                $candidate .= $this->alphabet[random_int(0, $alphabetLength - 1)];
            }

            if (! $this->isReserved($candidate) && ! $this->links->slugExists($domainId, $candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to generate a unique short link slug after maximum attempts.');
    }

    public function isReserved(string $slug): bool
    {
        return in_array(strtolower(trim($slug)), $this->reservedSlugs, true);
    }

    public function isValidFormat(string $slug): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{1,126}[A-Za-z0-9]$|^[A-Za-z0-9]{2}$/', $slug) === 1;
    }
}

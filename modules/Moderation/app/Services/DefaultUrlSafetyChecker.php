<?php

declare(strict_types=1);

namespace Modules\Moderation\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Moderation\Data\UrlValidationResult;
use Modules\Moderation\Enums\BlacklistRuleType;
use Modules\Moderation\Models\BlacklistRule;

final class DefaultUrlSafetyChecker implements UrlSafetyChecker
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly DomainResolver $domains,
        private readonly string $cacheKey,
        private readonly int $cacheTtlSeconds,
        private readonly bool $allowPrivateHosts,
    ) {}

    public function check(string $url): UrlValidationResult
    {
        $trimmed = trim($url);

        if ($trimmed === '' || strlen($trimmed) > 2048) {
            return UrlValidationResult::block('URL must be between 1 and 2048 characters.', 'format');
        }

        $parsed = parse_url($trimmed);

        if (! is_array($parsed)) {
            return UrlValidationResult::block('The provided URL is malformed.', 'format');
        }

        $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';

        if (! in_array($scheme, ['http', 'https'], true)) {
            return UrlValidationResult::block('Only HTTP and HTTPS URLs are permitted.', 'scheme');
        }

        $rawHost = isset($parsed['host']) ? strtolower(trim($parsed['host'], '[] ')) : '';

        if ($rawHost === '') {
            return UrlValidationResult::block('The URL must contain a valid hostname.', 'host');
        }

        if (! $this->allowPrivateHosts && $this->isPrivateOrLocalHost($rawHost)) {
            return UrlValidationResult::block('Private, loopback, or internal network URLs are not allowed.', 'ssrf');
        }

        if ($this->isPlatformDomain($rawHost)) {
            return UrlValidationResult::block('Shortening links pointing to this platform domain is not allowed.', 'loop');
        }

        return $this->checkBlacklistRules($trimmed, $rawHost);
    }

    public function invalidateCache(): void
    {
        $this->cache->forget($this->cacheKey);
    }

    private function isPrivateOrLocalHost(string $host): bool
    {
        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $isPublic = filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            );

            return $isPublic === false;
        }

        return false;
    }

    private function isPlatformDomain(string $host): bool
    {
        $normalized = rtrim($host, '.');

        return in_array($normalized, $this->domains->allActiveHosts(), true);
    }

    private function checkBlacklistRules(string $url, string $host): UrlValidationResult
    {
        $normalizedHost = rtrim($host, '.');
        $lowerUrl = strtolower($url);
        $tld = str_contains($normalizedHost, '.')
            ? substr($normalizedHost, (int) strrpos($normalizedHost, '.') + 1)
            : '';

        foreach ($this->activeRules() as $rule) {
            $matched = match ($rule['type']) {
                BlacklistRuleType::Domain->value => $normalizedHost === $rule['pattern']
                    || str_ends_with($normalizedHost, '.'.$rule['pattern']),
                BlacklistRuleType::Tld->value => $tld !== '' && $tld === $rule['pattern'],
                BlacklistRuleType::Keyword->value => $rule['pattern'] !== ''
                    && str_contains($lowerUrl, $rule['pattern']),
                BlacklistRuleType::Regex->value => $this->matchesSafeRegex($rule['pattern'], $url),
                default => false,
            };

            if ($matched) {
                $reason = $rule['reason'] ?? 'This URL matches a blocked moderation rule.';

                return UrlValidationResult::block($reason, $rule['type']);
            }
        }

        return UrlValidationResult::allow();
    }

    private function matchesSafeRegex(string $pattern, string $subject): bool
    {
        if ($pattern === '') {
            return false;
        }

        $result = @preg_match($pattern, $subject);

        return $result === 1;
    }

    /**
     * @return list<array{type: string, pattern: string, reason: string|null}>
     */
    private function activeRules(): array
    {
        /** @var list<array{type: string, pattern: string, reason: string|null}> $rules */
        $rules = $this->cache->remember(
            $this->cacheKey,
            $this->cacheTtlSeconds,
            static fn (): array => BlacklistRule::query()
                ->where('is_active', true)
                ->get(['type', 'pattern', 'reason'])
                ->map(static fn (BlacklistRule $rule): array => [
                    'type' => $rule->type->value,
                    'pattern' => $rule->pattern,
                    'reason' => $rule->reason,
                ])
                ->values()
                ->all(),
        );

        return $rules;
    }
}

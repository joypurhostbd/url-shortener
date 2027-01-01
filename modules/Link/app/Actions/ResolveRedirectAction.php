<?php

declare(strict_types=1);

namespace Modules\Link\Actions;

use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\RedirectResolution;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectOutcome;

final class ResolveRedirectAction
{
    public function __construct(
        private readonly DomainResolver $domains,
        private readonly LinkRepository $links,
    ) {}

    public function execute(string $host, string $slug, bool $isPasswordUnlocked = false): RedirectResolution
    {
        $domain = $this->domains->resolveByHost($host);

        if ($domain === null) {
            $fallback = $this->domains->defaultDomain();

            if ($fallback->host !== strtolower($host)) {
                return new RedirectResolution(
                    outcome: RedirectOutcome::NotFound,
                    httpStatus: 404,
                );
            }

            $domain = $fallback;
        }

        $link = $this->links->findByDomainAndSlug($domain->id, $slug);

        if ($link === null) {
            return new RedirectResolution(
                outcome: RedirectOutcome::NotFound,
                targetUrl: $domain->notFoundRedirectUrl,
                httpStatus: 404,
            );
        }

        if ($link->status !== LinkStatus::Active) {
            return new RedirectResolution(
                outcome: RedirectOutcome::Disabled,
                link: $link,
                httpStatus: 410,
            );
        }

        if ($link->isExpired()) {
            return new RedirectResolution(
                outcome: RedirectOutcome::Expired,
                link: $link,
                httpStatus: 410,
            );
        }

        if ($link->hasReachedClickLimit()) {
            return new RedirectResolution(
                outcome: RedirectOutcome::ClickLimitReached,
                link: $link,
                httpStatus: 410,
            );
        }

        if ($link->hasPassword && ! $isPasswordUnlocked) {
            return new RedirectResolution(
                outcome: RedirectOutcome::PasswordRequired,
                link: $link,
                httpStatus: 302,
            );
        }

        return new RedirectResolution(
            outcome: RedirectOutcome::Redirect,
            link: $link,
            targetUrl: $link->originalUrl,
            httpStatus: $link->redirectType->value,
        );
    }
}

<?php

declare(strict_types=1);

namespace Modules\Link\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Link\Actions\ResolveRedirectAction;
use Modules\Link\Data\LinkData;
use Modules\Link\Enums\RedirectOutcome;
use Modules\Link\Events\LinkClicked;

final class RedirectController extends Controller
{
    public function __invoke(Request $request, string $slug, ResolveRedirectAction $resolver): RedirectResponse|Response
    {
        $host = $request->getHost();
        $initial = $resolver->execute($host, $slug, isPasswordUnlocked: false);

        if ($initial->outcome === RedirectOutcome::PasswordRequired && $initial->link !== null) {
            $sessionKey = self::unlockSessionKey($initial->link->publicId);

            if ($request->session()->get($sessionKey) === true) {
                $initial = $resolver->execute($host, $slug, isPasswordUnlocked: true);
            }
        }

        return match ($initial->outcome) {
            RedirectOutcome::Redirect => $this->performRedirect($request, $initial->link, (string) $initial->targetUrl, $initial->httpStatus),
            RedirectOutcome::PasswordRequired => redirect()->route('link.unlock.show', [
                'publicId' => $initial->link?->publicId,
            ]),
            RedirectOutcome::Expired => response()->view('link::unavailable', [
                'heading' => 'Link Expired',
                'message' => 'This short link has expired and is no longer active.',
            ], 410),
            RedirectOutcome::ClickLimitReached => response()->view('link::unavailable', [
                'heading' => 'Click Limit Reached',
                'message' => 'This short link has reached its maximum number of visits.',
            ], 410),
            RedirectOutcome::Disabled => response()->view('link::unavailable', [
                'heading' => 'Link Unavailable',
                'message' => 'This short link has been disabled.',
            ], 410),
            RedirectOutcome::NotFound => $initial->targetUrl !== null
                ? redirect()->away($initial->targetUrl, 302)
                : abort(404),
        };
    }

    public static function unlockSessionKey(string $publicId): string
    {
        return 'link_unlocked.'.$publicId;
    }

    private function performRedirect(
        Request $request,
        ?LinkData $link,
        string $targetUrl,
        int $status,
    ): RedirectResponse {
        if ($link !== null) {
            LinkClicked::dispatch(
                linkId: $link->id,
                linkPublicId: $link->publicId,
                domainId: $link->domainId,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
                referer: $request->headers->get('referer'),
                clickedAtIso: now()->toIso8601String(),
            );
        }

        $response = redirect()->away($targetUrl, $status);

        if ($status === 302) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Link\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Enums\LinkStatus;

final class UnlockLinkController extends Controller
{
    public function show(string $publicId, LinkRepository $links): View|RedirectResponse
    {
        $link = $links->findByPublicId($publicId);

        if ($link === null || $link->status !== LinkStatus::Active || ! $link->hasPassword) {
            abort(404);
        }

        return view('link::unlock', [
            'publicId' => $link->publicId,
            'title' => $link->title,
        ]);
    }

    public function store(
        Request $request,
        string $publicId,
        LinkRepository $links,
        DomainResolver $domains,
    ): RedirectResponse {
        /** @var array{password: string} $validated */
        $validated = $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        $link = $links->findByPublicId($publicId);

        if ($link === null || $link->status !== LinkStatus::Active || $link->passwordHash === null) {
            abort(404);
        }

        if (! Hash::check($validated['password'], $link->passwordHash)) {
            return back()->withErrors([
                'password' => 'Incorrect password for this protected link.',
            ]);
        }

        $request->session()->put(RedirectController::unlockSessionKey($link->publicId), true);

        $domain = $domains->resolveById($link->domainId);

        if ($domain !== null) {
            return redirect()->to('/'.$link->slug);
        }

        return redirect()->route('link.redirect', ['slug' => $link->slug]);
    }
}

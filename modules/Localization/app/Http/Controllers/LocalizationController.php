<?php

declare(strict_types=1);

namespace Modules\Localization\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Localization\Contracts\TranslationManager;

final class LocalizationController extends Controller
{
    public function switch(string $code, Request $request, TranslationManager $translations): RedirectResponse
    {
        $normalized = strtolower(trim($code));
        $valid = array_map(static fn ($l): string => $l->code, $translations->activeLanguages());

        abort_unless(in_array($normalized, $valid, true), 404);

        $sessionKey = (string) config('localization.session_key', 'jph_locale');
        $cookieName = (string) config('localization.cookie_name', 'jph_locale');
        $resolvedCookie = $cookieName !== '' ? $cookieName : 'jph_locale';

        $request->session()->put($sessionKey, $normalized);

        return redirect()
            ->back(fallback: route('home'))
            ->withCookie(cookie($resolvedCookie, $normalized, 60 * 24 * 180));
    }
}

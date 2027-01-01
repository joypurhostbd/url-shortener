<?php

declare(strict_types=1);

namespace Modules\Appearance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Appearance\Enums\ColorScheme;

final class AppearanceController extends Controller
{
    public function switchScheme(string $scheme, Request $request): RedirectResponse
    {
        $enum = ColorScheme::tryFrom(strtolower(trim($scheme)));
        abort_if($enum === null, 404);

        $sessionKey = (string) config('appearance.scheme_session_key', 'jph_color_scheme');
        $cookieName = (string) config('appearance.scheme_cookie_name', 'jph_color_scheme');
        $resolvedCookie = $cookieName !== '' ? $cookieName : 'jph_color_scheme';

        $request->session()->put($sessionKey, $enum->value);

        return redirect()
            ->back(fallback: route('home'))
            ->withCookie(cookie($resolvedCookie, $enum->value, 60 * 24 * 180));
    }
}

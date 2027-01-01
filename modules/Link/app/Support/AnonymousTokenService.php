<?php

declare(strict_types=1);

namespace Modules\Link\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

final class AnonymousTokenService
{
    public function currentTokenHash(?Request $request = null): ?string
    {
        $req = $request ?? request();
        $raw = $req->cookie($this->cookieName());

        if (! is_string($raw) || strlen($raw) < 32) {
            return null;
        }

        return hash('sha256', $raw);
    }

    public function ensureTokenHash(?Request $request = null): string
    {
        $existing = $this->currentTokenHash($request);

        if ($existing !== null) {
            return $existing;
        }

        $raw = bin2hex(random_bytes(32));

        Cookie::queue(
            Cookie::make(
                name: $this->cookieName(),
                value: $raw,
                minutes: (int) config('link.anonymous_cookie_minutes', 43200),
                path: '/',
                domain: null,
                secure: (bool) config('session.secure', false),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            ),
        );

        return hash('sha256', $raw);
    }

    private function cookieName(): string
    {
        return (string) config('link.anonymous_cookie_name', 'jph_anon_links');
    }
}

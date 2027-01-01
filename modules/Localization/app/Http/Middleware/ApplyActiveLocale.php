<?php

declare(strict_types=1);

namespace Modules\Localization\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Localization\Contracts\TranslationManager;
use Symfony\Component\HttpFoundation\Response;

final class ApplyActiveLocale
{
    public function __construct(
        private readonly TranslationManager $translations,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install', 'install/*')) {
            return $next($request);
        }

        try {
            $sessionKey = (string) config('localization.session_key', 'jph_locale');
            $cookieName = (string) config('localization.cookie_name', 'jph_locale');

            $preferred = $request->session()->get($sessionKey) ?? $request->cookie($cookieName);
            $activeCodes = array_map(
                static fn ($l): string => $l->code,
                $this->translations->activeLanguages(),
            );

            $locale = is_string($preferred) && in_array($preferred, $activeCodes, true)
                ? $preferred
                : $this->translations->defaultLocale();

            app()->setLocale($locale);
        } catch (\Throwable $e) {
            if (is_file(storage_path('app/installed.lock'))) {
                report($e);
            }
        }

        return $next($request);
    }
}

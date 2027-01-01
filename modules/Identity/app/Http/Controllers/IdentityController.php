<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Actions\HandleSocialCallbackAction;
use Modules\Identity\Enums\SocialProvider;
use Modules\Identity\Services\SocialAuthManager;

final class IdentityController extends Controller
{
    public function redirect(string $provider, Request $request, SocialAuthManager $manager): RedirectResponse
    {
        $enum = SocialProvider::tryFrom($provider);
        abort_if($enum === null, 404);

        $oauth = $manager->driver($enum);
        abort_unless($oauth->isEnabled(), 404);

        $state = Str::random(40);
        $request->session()->put("identity.oauth_state.{$enum->value}", $state);

        $codeChallenge = null;
        if ($enum === SocialProvider::X) {
            $verifier = Str::random(64);
            $request->session()->put("identity.oauth_verifier.{$enum->value}", $verifier);
            $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        }

        $redirectUri = route('identity.social.callback', ['provider' => $enum->value]);

        return redirect()->away($oauth->authorizationUrl($redirectUri, $state, $codeChallenge));
    }

    public function callback(
        string $provider,
        Request $request,
        SocialAuthManager $manager,
        HandleSocialCallbackAction $handler,
    ): RedirectResponse {
        $enum = SocialProvider::tryFrom($provider);
        abort_if($enum === null, 404);

        $oauth = $manager->driver($enum);
        abort_unless($oauth->isEnabled(), 404);

        $expectedState = (string) $request->session()->pull("identity.oauth_state.{$enum->value}", '');
        $givenState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || $givenState === '' || ! hash_equals($expectedState, $givenState) || $code === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Social login session expired or invalid state. Please try again.',
            ]);
        }

        $verifier = $request->session()->pull("identity.oauth_verifier.{$enum->value}");
        $redirectUri = route('identity.social.callback', ['provider' => $enum->value]);

        try {
            $socialUser = $oauth->fetchUser($code, $redirectUri, is_string($verifier) ? $verifier : null);
            $user = $handler->execute($socialUser);
        } catch (ValidationException $e) {
            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => "Unable to sign in with {$enum->label()}. Please try again.",
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}

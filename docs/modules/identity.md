# Identity Module (`modules/Identity`)

Extends host Fortify authentication with instant OAuth 2.0 Social Logins for **Google**, **Facebook**, and **X (Twitter with PKCE S256)**.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `social_accounts` | Links external OAuth provider identities to local users | `user_id` (FK), `provider` (`google`/`facebook`/`x`), `provider_user_id` (unique with `provider`), `email`, `avatar_url` |

## Security & Architecture

- Strategy contract `Modules\Identity\Contracts\SocialOAuthProvider` (`GoogleOAuthProvider`, `FacebookOAuthProvider`, `XTwitterOAuthProvider`) orchestrated by `SocialAuthManager`.
- Enforces cryptographically random session `state` (CSRF protection) and PKCE `S256` challenge/verifier for X (Twitter).
- Strictly respects `Feature::SocialLogins`, `Feature::PrivateMode`, and `Feature::Registration`: when Private Mode is enabled or registration is disabled, unknown social identities are blocked from creating new accounts.
- Provider secrets are stored encrypted at rest via `Core\Contracts\SettingsRepository` and configured in Filament at `/admin/social-auth-settings`.
- Conditional login buttons (`identity::partials.login-buttons`) render on `/login` only when at least one provider is enabled.

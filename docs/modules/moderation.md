# Moderation Module (`modules/Moderation`)

Provides URL safety validation, SSRF/loop defense, dynamic blacklist filtering, and pluggable Captcha verification for anonymous link shortening.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `blacklist_rules` | Dynamic URL block rules | `public_id` (ULID), `type` (`domain`/`tld`/`keyword`/`regex`), `pattern`, `reason`, `is_active` |

## Public Contracts & DTOs

- **`Modules\Moderation\Contracts\UrlSafetyChecker`**
  - `check(string $url): UrlValidationResult`
  - `invalidateCache(): void`
- **`Modules\Moderation\Contracts\CaptchaVerifier`**
  - `driver(): CaptchaDriver` (`none`, `recaptcha_v3`, `turnstile`)
  - `isEnabled(): bool`
  - `siteKey(): ?string`
  - `verify(?string $token, ?string $remoteIp = null): bool`

## Security Guarantees

- Only `http` and `https` schemes are permitted.
- Loopback, private, link-local, and reserved IP literals plus `.localhost`/`.local`/`.internal` hostnames are blocked by default (`MODERATION_ALLOW_PRIVATE_HOSTS=false`).
- Platform domains returned by `DomainResolver::allActiveHosts()` are rejected to prevent infinite redirect loops.
- Regex rules are validated on save in Filament and evaluated defensively.
- Captcha secret keys are stored encrypted via `Core` `SettingsRepository::set(..., encrypt: true)` and Captcha verification fails closed on upstream timeout/error.

## Admin Integration

- `Modules\Moderation\Filament\ModerationFilamentPlugin` registers:
  - `BlacklistRuleResource` (`/admin/blacklist-rules`)
  - `ManageModerationSettings` (`/admin/moderation-settings`)

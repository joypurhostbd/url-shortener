# Security Audit & Production Hardening Matrix

> **Scope:** Full 20-module audit of **JoypurHost URL Shortener** (`D:\url-shortener`, PHP 8.6 + Laravel 13 + Filament 5 + Livewire 4).
> **Reference Standard:** OWASP Top 10:2021 + ADR-0002 (Workspace Tenancy) + ADR-0005 (Hardened Updater & Safe Template Editor) + Independent EGM Plugin Audit (`egm-design` & `egm-codebase-details`).

---

## 1. Executive Summary

All 20 modular monolith domains have been audited and verified against automated security, static analysis, architecture boundary, and independent EGM design/codebase review gates:

- **Static Analysis:** Larastan **Level 7** — `0 errors` across `app/` and all 20 `modules/*`.
- **Architecture Isolation:** `tests/Arch/ArchitectureTest.php` dynamically enforces **zero cross-module Eloquent model imports** across all 20 modules and `App\`, plus `declare(strict_types=1)` across every module class.
- **Automated Security & Functional Coverage:** Pest 5 suite (`140 tests`, `1,720 assertions`) covering RBAC, workspace isolation, payment signature verification, SSRF blocking, XSS sanitization, Web Installer lockout + `INSTALLER_TOKEN` + `.env` whitelist, Ed25519 updater tampering/Zip-Slip/anti-downgrade/rollback defenses, and Universal Git Management SSRF/leading-dash-SSH/path-traversal/stateless-webhook/rollback defenses.

---

## 2. OWASP Top 10:2021 Control Matrix

| OWASP Category | Risk Area in URL Shortener | Enforced Controls | Verified In |
|---|---|---|---|
| **A01: Broken Access Control** | Cross-user/cross-workspace link, QR, Bio, Campaign, Domain, Pixel, Splash, Invoice & Receipt access; Filament admin access; 1-Click Updater privilege escalation | Strict Eloquent Policies (`LinkPolicy`, `QrCodePolicy`, `BioPagePolicy`, `DomainPolicy`, `PixelPolicy`, `SplashPagePolicy`, `CampaignPolicy`); `User::canAccessPanel()` restricted to `super-admin` / `admin`; `SystemUpdaterPage` (`canAccess`, `checkUpdates`, `applyUpdate`) strictly restricted to `super-admin` with `#[Locked]` Livewire manifest state; private receipt download authorized by owner/admin; ULID `public_id` exposed externally | `tests/Feature/Admin/*`, `modules/*/tests/*`, `SignedUpdaterTest` |
| **A02: Cryptographic Failures** | Plaintext secrets in DB; predictable tokens; raw IP logging; forged release archives | Transparent encryption at rest (`settings.is_encrypted`) for payment, AI, Captcha, and OAuth secrets; SHA-256 hashed workspace invite & anonymous history tokens; daily HMAC-SHA256 visitor hashing (no raw IPs stored in `analytics_hits`); detached **Ed25519** (`ext-sodium`) over `jph-release-v2` (binding `version`, `sha256`, `min_php`, `download_url`, `sha256(release_notes)`) + **SHA-256** verification for all 1-Click updates | `modules/Core`, `modules/Analytics`, `modules/Team`, `modules/System` |
| **A03: Injection (SQLi / XSS / Blade Injection)** | SQL injection, stored XSS in Bio/Splash/Pixels/Themes/Ads/CMS, SSTI via Template Editor, `.env` injection | Parameterized Eloquent/Query Builder queries only; strict per-provider regexes for all 16 tracking pixel IDs (`PixelProvider`); **ADR-0005** `ThemeCssSanitizer` + `SafeHtmlSanitizer` enforced at both **write and read time** (strips `<script>`, `<iframe>`, `on*`, `javascript:`, `@php`, `<?php`, `{{ }}`); `SafeMarkdownRenderer` strips raw HTML and unsafe URL schemes; `SafeEnvWriter` enforces explicit key whitelist (`APP_NAME`, `APP_URL`, `APP_VERSION`), rejects `\r`/`\n`/`\0`, and sets `0600` perms | `PixelAndSplashTest`, `AppearanceThemeAndAdsTest`, `CmsBlogPagesHelpTest`, `WebInstallerTest` |
| **A04: Insecure Design** | Floating-point money drift; duplicate billing webhook crediting; AI credit race conditions; downgrade/replay attacks | `BIGINT UNSIGNED` minor-unit `MoneyData` + basis-point tax math; `DB::transaction()` + `lockForUpdate()` + unique `idempotency_key` on billing & `AiCreditMeter` (auto-refund on upstream failure); strict anti-downgrade `version_compare(..., '>')` backed by persisted `SystemVersionResolver` (`storage/app/system-version.txt`) | `BillingCoreAndCheckoutTest`, `AiCopilotTest`, `SignedUpdaterTest` |
| **A05: Security Misconfiguration** | Exposed `/install` wizard on live sites; `APP_DEBUG=true`; wildcard hosts; Redis unserialize RCE | `EnsureNotInstalled` dual-gate (`installed.lock` OR existing `super-admin` user → HTTP `404`), fail-closed on DB outage in production, rate-limited (`throttle:10,1`), optional `INSTALLER_TOKEN` bootstrap secret; `SystemHealthAuditor` checks PHP/extensions, DB, cache, `storage/` writability, `APP_KEY`, `APP_DEBUG`, installer lock, and updater posture; plain-array Redis DTO serialization safe under Laravel 13 `allowed_classes => false` | `WebInstallerTest`, `Phase7AdminResourcesTest`, `LinkShortenerTest` |
| **A06: Vulnerable & Outdated Components** | Outdated framework/packages or insecure PHP versions | PHP `^8.6` (tested on 8.6.1), Laravel `13.49+`, Filament `5.12+`, Livewire `4.4+`, `composer.lock` pinned, GitHub Actions CI running Pint + Larastan + Pest on every push | `composer.json`, `.github/workflows/ci.yml` |
| **A07: Identification & Authentication Failures** | Unauthorized signups in Private Mode; OAuth CSRF; brute-force link password guessing | Laravel Fortify with 2FA & Passkeys; `EnsureRegistrationEnabled` enforcing `Feature::PrivateMode` & `Feature::Registration` across both email and OAuth (`HandleSocialCallbackAction`); OAuth 2.0 `state` validation + PKCE S256 (X); rate-limited password unlock (`/l/{publicId}/unlock`) and Captcha verification (reCAPTCHA v3 / Turnstile, fail-closed) | `PrivateModeTest`, `SocialLoginTest`, `LinkShortenerTest` |
| **A08: Software & Data Integrity Failures** | Unsigned/tampered 1-Click updates; Zip-Slip / symlink / Zip-Bomb / duplicate-entry archive extraction; partial-update corruption; unverified webhooks | **Ed25519** detached signature (`jph-release-v2`) + streamed download size cap + SHA-256 + `SafeZipArchiveExtractor` (extracts by entry index, blocks duplicate paths, `../`, absolute paths, symlinks, protected prefixes `.env`/`storage/`/`.git/`/`bootstrap/cache/`/`public/storage/`, and counts actual uncompressed bytes against `max_uncompressed_bytes`) + maintenance mode + atomic temp-file/rename overlay + pre-update backup (`0600`) & automatic migration + file rollback; fail-closed signature checks on PayPal, bKash, and Slack | `SignedUpdaterTest`, `PaymentGatewaysAndWebhooksTest`, `IntegrationWebhooksAndSlackTest` |
| **A09: Security Logging & Monitoring Failures** | Silent update/rollback failures or unlogged bank transfer approvals | Immutable `system_update_logs` audit table (explicitly records `rolled_back` vs `failed` if rollback itself errors); `payment_transactions` & `billing_webhook_events` audit trails; `webhook_deliveries` and `ai_usage_logs`; `/admin/system-health` dashboard | `modules/System`, `modules/Billing`, `modules/Integration`, `modules/AiCopilot` |
| **A10: Server-Side Request Forgery (SSRF)** | Malicious short URLs, outgoing webhooks, or updater URLs targeting loopback / RFC1918 / cloud metadata (`169.254.169.254`) | Shared `UrlSafetyChecker` (`DefaultUrlSafetyChecker`) blocks non-HTTP(S) schemes, loopback, private/reserved IPv4 & IPv6 ranges, and platform redirect loops; `Ed25519ReleaseVerifier` additionally enforces HTTPS port 443, rejects embedded userinfo, independently resolves DNS records rejecting private/reserved IPs, enforces `UPDATE_ALLOWED_HOSTS`, and uses `Http::withoutRedirecting()` | `ModerationTest`, `IntegrationWebhooksAndSlackTest`, `SignedUpdaterTest` |

---

## 3. Hardcoded Secrets & Hygiene Audit

Verified across `app/`, `modules/`, `integrations/`, and `database/seeders/`:

- **Zero hardcoded credentials or API keys:** `SuperAdminSeeder` reads `ADMIN_EMAIL` / `ADMIN_PASSWORD` from config and refuses to run if missing.
- **Zero hardcoded domains or paths:** `SystemDomainSeeder` derives the default domain from `config('app.url')`; all storage, staging, and backup paths derive from `storage_path()` / `base_path()`.
- **Zero secret leaks in logs or views:** Sensitive settings (`is_encrypted = true`) are encrypted with Laravel's `Crypt` and never echoed into public HTML or error payloads; `SafeEnvWriter` enforces an explicit allowed-key whitelist (`APP_NAME`, `APP_URL`, `APP_VERSION`), rejects `\r`/`\n`/`\0` control characters, rejects symlinked `.env`/`.env.bak`, and sets `0600` permissions.
- **WordPress companion plugin (`integrations/wordpress/joypurhost-shortener/`):** Uses dynamic WordPress options (`jph_shortener_api_url`, `jph_shortener_api_token`) with `esc_url_raw()`, `sanitize_text_field()`, and `manage_options` capability check on settings administration.

---

## 4. Residual Operational Responsibilities

Before opening the production VPS to public traffic, JoypurHost operations must verify:

1. Generate and store the Ed25519 private signing key **strictly offline** (build server vault only); set `UPDATE_PUBLIC_KEY` and `UPDATE_ALLOWED_HOSTS` in production `.env`.
2. Remove `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and `INSTALLER_TOKEN` from production `.env` after initial provisioning and confirm `storage/app/installed.lock` exists (`GET /install` → `404`).
3. Enable TLS 1.3, HSTS (via shared Nginx snippet), Redis authentication with `noeviction`, least-privilege MariaDB user, firewall rules (block public `3306` and `6379`), and scheduled encrypted daily database backups (`openssl enc -aes-256-cbc -pbkdf2`) with monthly restore verification.
4. Configure real production credentials via `/admin/billing-settings`, `/admin/moderation-settings`, `/admin/social-auth-settings`, and `/admin/ai-settings` only over HTTPS.

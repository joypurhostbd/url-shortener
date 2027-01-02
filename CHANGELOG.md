# Changelog

All notable changes to the **JoypurHost URL Shortener** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Security, Architecture, Performance & DRY Hardening Audit (5-Phase Incremental Refactor)
- **Security & IDOR/SSRF/XSS Hardening (Phase 1):**
  - Eliminated 11× duplicate `SendEmailVerificationNotification` registration by removing 18 empty `EventServiceProvider`s and adding `configureEmailVerification()` overrides to `Link` and `Integration`.
  - Hardened outbound SSRF defense with IPv4/IPv6 (`A`+`AAAA`) DNS resolution in `DefaultUrlSafetyChecker` and `ProcessGitEngine`, added `->withoutRedirecting()`, response body redaction, and working retry/backoff (`[10, 60, 300]`) in `DeliverWebhookJob`.
  - Closed 4 Critical IDOR vulnerabilities: locked & policy-authorized `Analytics\SubjectStats` via new `SubjectAuthorizer` contract; prevented Slack workspace takeover in `IntegrationManager::connectSlack()`; enforced link ownership in `AttachLinkToCampaignAction`; fixed `null !== null` ownership bypass in `GenerateClickInsightsAction`.
  - Enforced Sanctum token abilities (`links:read`, `links:write`, `hooks:write`) in `EnsureApiAccess`, removed internal `id` leak in `ApiAccountController`, validated splash/pixel ownership & transactional quota in `CreateShortLinkAction`, hardened `PaymentCallbackController` & `ProcessWebhookAction` against duplicate/corrupted callbacks, and replaced regex `SafeHtmlSanitizer` with a strict `DOMDocument` allowlist sanitizer.
- **Hot-Path Performance, Concurrency & Relational Integrity (Phase 2):**
  - Eliminated 6–7 synchronous uncached SQL queries on cache-warm redirects by passing owner/slug metadata on `LinkClicked` and queuing `DispatchLinkClickedWebhooks`.
  - Fixed 2× N+1 query bomb in `CachedEloquentLinkRepository` via batch `link_pixels` hydration and eager-loaded `targetingRules`; replaced non-atomic `analytics_daily_stats` updates with atomic `insertOrIgnore` + SQL increments; streamed analytics CSV via `->cursor()` generator; moved `Schema::hasTable()` inside cache-miss closures; added `Cache::lock` to `InvoiceNumberGenerator`.
  - Added `2027_01_02_000001_harden_relational_integrity_and_indexes.php` adding 11 composite/lookup indexes, 12 missing foreign keys (MariaDB/MySQL), and switching Billing `user_id`/`invoice_id` FKs to `restrictOnDelete()`.
- **Modular Monolith Boundaries & Arch Gate (Phase 3):**
  - Eliminated all 16 cross-module concrete imports via new `Modules\Link\Contracts\LinkManager` & `Modules\Analytics\Contracts\CsvExporter` contracts, `'api.access'` middleware alias, `DatabaseSeeder::baseSeeders()`, and provider-registered web middleware.
  - Locked all 6 wildcard `*` dependencies in `composer.json`, removed 6 leftover scaffolded `/api/v1/*` routes, added `declare(strict_types=1);` to 11 `RouteServiceProvider`s, and expanded `tests/Arch/ArchitectureTest.php` to block cross-module internals across all 20 modules.
- **DRY Primitives & SOLID Hardening (Phases 4–5):**
  - Extracted `Modules\Core\Concerns\HasPublicId` (15 models), `ResolvesAuthenticatedUser` (13 Livewire components), `Modules\System\Services\FilesystemCleaner` (3 duplicate recursive deletes), and `MoneyData::fromMajorDecimalString()` (decoupling `BkashGateway` from `PayPalGateway`).
  - Added public route rate limiting (`throttle:*`) on QR download/scan, redirects, BioPages, Campaigns, and OpenAPI spec; locked `BioPageEditor::$publicId`; combined 3 `LinkManager` stats queries into 1; wired `WorkspaceContext` into `AiCopilotWorkspace`.

### Added — Zero-Terminal 2-Stage Web Installer & CI Restoration
- Added **Stage 1 pre-vendor pure-PHP bootstrapper** (`bootstrap/web_installer.php`, gated from `public/index.php` only when `storage/app/installed.lock` is absent and `vendor/` or valid 32-byte `APP_KEY` is missing): runs PHP 8.6 checks, browser-triggered `composer install --no-dev` (`flock()` mutex, non-blocking `stream_select()` pipes, SHA-384-verified `composer.phar` fallback), live PDO DB test (DSN validation + `ATTR_LOCAL_INFILE => false`), real Redis `AUTH`/`PING` probe (auto-falling back to `file` + `database` queue), HMAC-bound `SameSite=Strict` CSRF + `Cache-Control: no-store`, and `0600` atomic `.env` + `APP_KEY` generation.
- Enhanced **Stage 2 (`modules/System`)**: added `RedirectToInstallerIfUninstalled` middleware (`/` → `/install` on fresh instances), made `ApplyActiveLocale` empty-DB safe, replaced `Cache::lock` with pre-migration `flock()`, wrapped Super Admin creation in `DB::transaction()`, wrote `installed.lock` immediately after commit before running `storage:link` + `filament:assets` + `optimize:clear`, and removed `/public/build` from `.gitignore` so servers without Node.js render full UI immediately.
- Restored `.github/` tracking in Git (`.github/workflows/ci.yml` & `.github/dependabot.yml`) so GitHub Actions CI runs automatically on pushes.
- Completed independent EGM security audit (`egm-design`) on the 2-Stage Web Installer and resolved all Critical, High, and Medium findings.

### Added — Universal Git Management Integration (`modules/System`) & CI Upgrade
- Extended `modules/System` incrementally with a hardened **Universal Git Deployment Manager** adapted from `maccpro/universal-git-management` (zero duplicate code, preserving the existing Ed25519 Signed ZIP Updater and sharing `system:update:lock`):
  - Added `system_git_deployments` and `system_git_deployment_steps` tables, `DeploymentStatus` / `StepStatus` / `DeploymentTrigger` / `GitDeployStrategy` enums, `ProcessRunner` / `GitEngine` / `GitDeploymentStrategy` contracts, and DTOs.
  - Implemented `SymfonyProcessRunner`, SSRF/injection-hardened `ProcessGitEngine` (`-c http.followRedirects=false`, `-c protocol.file.allow=never`, `UserKnownHostsFile`, `BatchMode=yes`, POSIX-quoted `GIT_SSH_COMMAND`), `DeploymentStateMachine`, `LaravelPipelineAdapter` (pre-activation build/migrate/storage:link + post-activation `queue:restart`), `InPlaceGitStrategy` (clean-tree guard, maintenance mode, non-detached rollback), `AtomicSymlinkStrategy` (`releases/` + `shared/` + atomic `current` switch + retention pruning + strict child-dir rollback containment), `SshDeployKeyGenerator` (`0600` rotation with cleanup), `GitSettings` (infrastructure-owned read-only `base_path`, encrypted `webhook_secret`), `GitDeploymentOrchestrator` (byte-safe truncation + secret redaction), `RunGitDeploymentJob` (`failed()` recovery hook), `TriggerGitDeploymentAction`, and `RollbackGitDeploymentAction`.
  - Added stateless fail-closed `POST /webhooks/system/git/{provider}` (`github` HMAC-SHA256 + `X-GitHub-Event: push` + delivery UUID replay deduplication; `gitlab` `X-Gitlab-Token` + `Push Hook`; ignores branch deletions), `super-admin`-only Filament `/admin/git-deployments`, and CLI commands (`system:git-status`, `system:git-deploy`, `system:git-rollback`).
- Upgraded `.github/workflows/ci.yml` (PHP 8.6 `sodium`/`pdo_sqlite`/`sqlite3`, pinned `actions/cache@0057852b...`, `timeout-minutes: 20`, `workflow_dispatch`, branch-safe `concurrency`, `MARIADB_*` live migration/seeder/Redis probe) and `composer.json` (`phpstan analyse --memory-limit=1G`).
- Completed independent EGM Plugin Audit (`egm-design` + `egm-codebase-details`) on the Git deployment subsystem and resolved all Critical, High, Medium, and Low findings.

### Added — Phase 7 (Hardened Web Installer, Ed25519-Signed 1-Click Updater, System Health & Production Runbooks)
- Created `modules/System` (`priority: 1`, 20th and final module):
  - `system_update_logs` audit table and `UpdateStatus` enum (`checking`, `backing_up`, `applying`, `completed`, `rolled_back`, `failed`).
  - Hardened Web Installer (`/install`, `throttle:10,1`, optional `INSTALLER_TOKEN`) with PHP 8.6 / extension / directory checks, whitelisted atomic `SafeEnvWriter` (`0600`, rejects `\r`/`\n`/`\0` & symlinks), `RunWebInstallAction`, and fail-closed `EnsureNotInstalled` lockout (`installed.lock` OR existing `super-admin` → HTTP `404`; fails closed on DB outage in production).
  - **ADR-0005** Ed25519-Signed 1-Click Updater (`Ed25519ReleaseVerifier`, `SafeZipArchiveExtractor`, `SystemBackupService`, `SystemVersionResolver`, `CheckForUpdatesAction`, `ApplySignedUpdateAction`) enforcing HTTPS (port 443, no userinfo) + DNS private-IP rejection + `UPDATE_ALLOWED_HOSTS` + SSRF check + no redirects + anti-downgrade SemVer + detached Ed25519 `jph-release-v2` signature (binding `download_url` & `release_notes`) + streamed download cap + SHA-256 + index-based Zip-Slip/duplicate/symlink/chunk-counted Zip-Bomb/protected-prefix checks + `Cache::lock` + maintenance mode (`down`/`up`) + atomic temp-file/rename overlay + `0600` pre-update backup & automatic migration/file rollback + `queue:restart` & `opcache_reset()`.
  - `SystemHealthAuditor` (9 production checks incl. `APP_KEY` and `storage/` writability) and Filament 5 `SystemFilamentPlugin` (`/admin/system-health` + `super-admin`-only `/admin/system-updater` with `#[Locked]` manifest state).
  - CLI commands `php artisan system:sign-release` and `php artisan system:install-lock`.
- Reserved `install` slug in `modules/Link/config/config.php`; documented `INSTALLER_TOKEN`, `UPDATE_CHANNEL_URL`, `UPDATE_ALLOWED_HOSTS`, and `UPDATE_PUBLIC_KEY` in `.env.example`.
- Expanded `tests/Arch/ArchitectureTest.php` dynamically across all **20 active modules**.
- Completed production deployment guide (`docs/setup/deployment.md`), full 20-module OWASP/ADR-0005 security audit (`docs/setup/security-audit.md`), and `docs/modules/system.md`, and resolved all independent EGM plugin audit (`egm-design` & `egm-codebase-details`) findings.

### Added — Phase 6 (Blog, Custom Pages, Help Center, Easy Translation, Themes & Ads)
- Extended `modules/Core` with `Feature::Blog`, `Feature::HelpCenter`, `Feature::Advertisements`; reserved 5 public slugs in `modules/Link`; registered `ApplyActiveLocale` in `bootstrap/app.php`.
- Created `modules/Localization` (`priority: 1`): DB-backed `languages` & `translations` tables, Redis-cached `TranslationManager`, `t_ui()` helper, automatic public language switcher (`/locale/{code}`), `LocalizationSeeder` (`en` + `bn`), and Filament `/admin/languages` & `/admin/translations` (with JSON bulk import).
- Created `modules/Appearance` (`priority: 2`): `themes` & `ad_slots` tables, 3 color schemes (`default`/`light`/`dark`), child-theme inheritance, ADR-0005 `ThemeCssSanitizer` & `SafeHtmlSanitizer` (defense-in-depth at write & read time), `/theme-scheme/{scheme}` switcher, ad-free paid subscriber support, `AppearanceSeeder`, and Filament `/admin/themes` (Safe Template Editor) & `/admin/ad-slots`.
- Created `modules/Cms` (`priority: 3`): Blog (`/blog`, categories, SEO meta), Custom Pages (`/pages/{slug}` + dynamic footer links), searchable Help Center (`/help` + helpfulness feedback), `SafeMarkdownRenderer`, `CmsDefaultSeeder`, and 5 Filament resources.
- Updated `resources/views/welcome.blade.php` and expanded `tests/Arch/ArchitectureTest.php` dynamically across all 19 active modules.

### Added — Phase 5 (Developer API v1, Slack/Zapier/WordPress Integrations, AI Copilot & Social Logins)
- Extended `modules/Core` with `Feature::AiCopilot`, `Feature::Integrations`, `Feature::SocialLogins`; exempted `webhooks/integrations/*` from CSRF in `bootstrap/app.php`.
- Created `modules/Identity` (`priority: 3`): Google, Facebook, and X (OAuth 2.0 + PKCE S256) social logins respecting `Feature::PrivateMode` & `Feature::Registration`, `social_accounts` table, conditional `/login` buttons, and `/admin/social-auth-settings`.
- Created `modules/Developer` (`priority: 5`): Sanctum REST API v1 (`/api/v1/me`, `/api/v1/domains`, `/api/v1/links` CRUD + `/stats`, `/api/v1/openapi.json`), `EnsureApiAccess` plan gate, `/developer` Livewire API Key Manager, and `/admin/api-tokens`.
- Created `modules/Integration` (`priority: 5`) & `integrations/wordpress/joypurhost-shortener/`: queued SSRF-protected HMAC-signed webhooks (`DeliverWebhookJob`), Zapier REST Hooks (`/api/v1/hooks/*`), signed Slack `/shorten` slash command, `/integrations` UI, Filament admin, and WordPress companion plugin.
- Created `modules/AiCopilot` (`priority: 5`): OpenAI, Google Gemini, and Anthropic Claude strategy providers generating slugs, Bio copy, and click insights with atomic monthly credit metering (`ai_credit_ledgers`, `ai_usage_logs`), per-minute rate limits, automatic refund on upstream errors, `/ai-copilot` UI, and `/admin/ai-settings` + `/admin/ai-usage-logs`.
- Expanded `tests/Arch/ArchitectureTest.php` dynamically across all 16 active modules.

### Added — Phase 4 (SaaS Billing, Quotas, Invoices & Payment Gateways)
- Extended `modules/Core` with `Feature::SaasBilling`; exempted `webhooks/billing/*` from CSRF in `bootstrap/app.php`; reserved `billing`, `pricing`, `invoices`, `webhooks` slugs in `modules/Link`.
- Created `modules/Billing` (`priority: 1`):
  - 5 tables (`plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events`) with integer minor-unit `MoneyData` and exact basis-point tax math (zero float arithmetic).
  - `EntitlementChecker` (`PlanEntitlementChecker`) enforcing quotas and per-plan features across `Link`, `QrCode`, `BioPage`, `Domain`, `Campaign`, `Pixel`, `Splash`, and `Team` without cross-module Eloquent model imports.
  - Pluggable `PaymentGateway` strategy (`PaymentGatewayManager`): **PayPal REST v2** (Orders create/capture + fail-closed `verify-webhook-signature`), **bKash Tokenized Checkout** (grant/create/execute + fail-closed HMAC-SHA256 `X-Bkash-Signature`), and **Bank Transfer** (private receipt upload + Filament admin Approve/Reject with audit trail).
  - Atomic idempotent payment state machine (`StartCheckoutAction`, `CompletePaymentAction`, `ApproveBankTransferAction`, `RejectBankTransferAction`, `CancelSubscriptionAction`, `ProcessWebhookAction`), sequential `InvoiceNumberGenerator`, and `BillingPlanSeeder` (Free / Pro / Business).
  - Public `/pricing` page (accessible Monthly/Yearly toggle), authenticated `/billing` Livewire dashboard, printable HTML `/billing/invoices/{publicId}`, authorized `/billing/receipts/{publicId}`, and Filament 5 `BillingFilamentPlugin` (`/admin/plans`, `/admin/subscriptions`, `/admin/invoices`, `/admin/payment-transactions`, `/admin/billing-settings`).
- Expanded `tests/Arch/ArchitectureTest.php` dynamically across all 12 active modules.

### Added — Phase 3 (Teams, Custom Domains, Campaigns & Rotator, Targeting, UTMs, Splash/Overlays & Pixels)
- Extended `modules/Core` with Phase 3 feature toggles (`GeoTargeting`, `DeviceTargeting`, `CustomDomains`, `SplashPages`, `Pixels`).
- Created `modules/Team`:
  - `workspaces`, `workspace_members`, and `workspace_invitations` (SHA-256 hashed one-time invite tokens with email and expiry enforcement).
  - `WorkspaceContext` (`SessionWorkspaceContext`), `WorkspaceRole` (`owner`, `admin`, `editor`, `viewer`), `WorkspacePermission`, Livewire `TeamManager` (`/team`), `/invitations/{token}`, and Filament `WorkspaceResource` (`/admin/workspaces`).
- Extended `modules/Domain`:
  - User/workspace custom domain registration (`pending_verification` → `active`), `DnsVerifier` (`NativeDnsVerifier` supporting TXT `_joypurhost-verify.{host}` and CNAME), `DomainPolicy`, `DomainResolver::availableForUser()`, and Livewire `CustomDomainManager` (`/domains`).
- Created `modules/Pixel`:
  - `pixels` table supporting 16 ad/analytics providers with strict anti-XSS ID regex validation, `PixelResolver`, `PixelSnippetRenderer`, Livewire `PixelManager` (`/pixels`), and Filament `PixelResource` (`/admin/pixels`).
- Created `modules/Splash`:
  - `splash_pages` table supporting custom countdown Splash pages, 5 CTA Overlay types (`message`, `coupon`, `contact`, `poll`, `newsletter`), `DefaultMediaPageDetector` (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify), Livewire `SplashManager` (`/splash-pages`), and Filament `SplashPageResource` (`/admin/splash-pages`).
- Created `modules/Campaign`:
  - `campaigns` & `campaign_links` tables, public Campaign Hub (`/c/{slug}`), atomic Sequential & Weighted Link Rotator (`/r/{slug}`), aggregated analytics (`/campaigns/{publicId}/analytics` & CSV export), Livewire `CampaignManager` (`/campaigns`), and Filament `CampaignResource` (`/admin/campaigns`).
- Extended `modules/Link`:
  - Geo (Country+State → Country) & Device `TargetingEngine`, `UrlParameterMerger` (UTMs & custom params preserving query & `#fragment`), Splash/Overlay/Media/Pixel interstitial rendering, workspace-aware `LinkPolicy`, and upgraded `LinkManager` UI.
- Expanded `tests/Arch/ArchitectureTest.php` across all 11 active modules.

### Added — Phase 2 (Analytics, Advanced QR Generator & Bio Pages)
- Created `modules/Analytics`:
  - `analytics_hits` (append-only, privacy-hashed daily unique visitor tracking without storing raw IPs) and `analytics_daily_stats` (pre-aggregated daily rollups).
  - `MaxMindGeoIpResolver` (`maxmind-db/reader`, graceful offline fallback), `MatomoUserAgentParser` (`matomo/device-detector` for bot filtering & device/OS/browser detection), queued `RecordAnalyticsHitJob`, `EloquentAnalyticsReader`, and RFC-4180 `CsvExportResponder` (`league/csv`).
  - Reusable Livewire 4 `<livewire:analytics::subject-stats />` dashboard (7d/30d/90d charts, top countries/referrers/devices/browsers/OS, CSV export) shared by Links, QR Codes, and Bio Pages.
  - Filament 5 `AnalyticsFilamentPlugin` & `PlatformTrafficWidget`.
  - Connected `LinkClicked` to `AnalyticsRecorder` via `RecordLinkAnalyticsHit` listener and added `/links/{publicId}/analytics` + `/export`.
- Created `modules/QrCode`:
  - `qr_codes` table supporting 9 QR payload types (`url`, `text`, `email`, `sms`, `phone`, `wifi`, `vcard`, `geo`, `event`).
  - `EndroidQrRenderer` (`endroid/qr-code` v6.4) supporting custom colors, block shapes, labels, raster center logo embedding, and SVG/PNG exports (`/qr-codes/{publicId}/download/{format}`).
  - Dynamic QR mode with public scan tracking (`/q/{publicId}`), Livewire 4 `QrCodeManager` with live SVG preview, strict `QrCodePolicy`, and Filament 5 `QrCodeResource` (`/admin/qr-codes`).
- Created `modules/BioPage`:
  - `bio_pages` and `bio_blocks` tables supporting 8 block types (`link`, `social`, `heading`, `text`, `image`, `video`, `contact`, `divider`), 5 theme presets + custom colors/gradients/button shapes, and safe YouTube/Vimeo video embed whitelisting.
  - Public Bio profile route (`/@{slug}`) and tracked outbound link route (`/@{slug}/go/{blockPublicId}`), Livewire 4 `BioPageManager` & `BioPageEditor` with live mobile preview, strict `BioPagePolicy`, and Filament 5 `BioPageResource` (`/admin/bio-pages`).
- Set `modules/Link` priority to `99` so its catch-all `GET /{slug}` route always registers last after all other modules.
- Expanded `tests/Arch/ArchitectureTest.php` dynamically across all 7 active modules.

### Added — Phase 1 (Core Link Shortener, System Domains & Moderation)
- Created `modules/Domain`:
  - `domains` table with ULID `public_id`, lowercase host normalization, single-default invariant, and Phase 3 custom-domain columns (`user_id`, `verified_at`).
  - `DomainResolver` contract and Redis-cached `CachedEloquentDomainResolver` with automatic cache invalidation.
  - `SystemDomainSeeder` dynamically seeding the primary domain from `config('app.url')`.
  - Filament 5 `DomainFilamentPlugin` & `DomainResource` (`/admin/domains`).
- Created `modules/Moderation`:
  - `blacklist_rules` table (`domain`, `tld`, `keyword`, `regex`) with cached active-rule lookups and regex validation.
  - `UrlSafetyChecker` enforcing HTTP/HTTPS schemes, SSRF/loopback/private-IP blocking, platform redirect-loop defense, and blacklist rules.
  - Strategy-pattern `CaptchaVerifier` supporting `none`, `Google reCAPTCHA v3`, and `Cloudflare Turnstile` (encrypted secret key storage, fail-closed HTTP verification).
  - Filament 5 `ModerationFilamentPlugin`, `BlacklistRuleResource` (`/admin/blacklist-rules`), and `ManageModerationSettings` (`/admin/moderation-settings`).
- Created `modules/Link`:
  - `links` table supporting custom aliases, 301/302 redirects, password protection, expiration, click caps, and hashed anonymous history tokens.
  - `RandomBase62SlugGenerator` (collision-safe, reserved-slug aware) and Redis-cached `CachedEloquentLinkRepository`.
  - Single-source-of-truth Actions (`CreateShortLinkAction`, `UpdateShortLinkAction`, `DeleteShortLinkAction`, `ResolveRedirectAction`), strict `LinkPolicy`, and async `LinkClicked` event + queued `IncrementLinkClickCount` listener.
  - Catch-all redirect engine (`GET /{slug}`), rate-limited password unlock flow (`/l/{publicId}/unlock`), and `410 Gone` unavailable states.
  - Livewire 4 + Flux 2 `GuestShortener` (homepage + Anonymous Last-10 History) and `LinkManager` (`/dashboard`, `/links`).
  - Filament 5 `LinkFilamentPlugin` & `LinkResource` (`/admin/links`).
- Enforced `Feature::PrivateMode` and `Feature::Registration` server-side via `EnsureRegistrationEnabled` middleware.
- Expanded `tests/Arch/ArchitectureTest.php` to enforce zero cross-module Eloquent model imports across `Core`, `Domain`, `Moderation`, `Link`, and `App`.

### Added — Phase 0 (Foundation & Modular Monolith Infrastructure)
- Bootstrapped Laravel 13 application on PHP 8.6 with the official Livewire 4 starter kit (Flux 2, Fortify authentication with 2FA and Passkeys, Tailwind CSS 4, Vite Plus).
- Configured modular monolith architecture using `nwidart/laravel-modules` v13 (`modules/` directory, `Modules\` namespace, custom stubs in `stubs/modules/`, automatic Composer autoloading via `wikimedia/composer-merge-plugin`).
- Created `modules/Core` shared kernel module:
  - `settings` migration supporting JSON-encoded values and transparent encryption at rest (`is_encrypted`).
  - `SettingsRepository` contract and Redis-cached `CachedEloquentSettingsRepository` with group-level cache invalidation.
  - `Feature` backed enum, `FeatureManager` contract, `SettingsFeatureManager`, and `settings()` / `feature_enabled()` helpers.
  - `CoreSettingsSeeder` for idempotent default settings and feature flags.
  - `CoreFilamentPlugin` and Filament 5 `ManageSettings` page (`/admin/settings`).
- Installed and configured Filament 5 administration panel at `/admin`:
  - Dynamic module plugin discovery via `ModuleFilamentPluginDiscovery` (OCP-compliant).
  - Role-based access control via `spatie/laravel-permission` and `RoleName` enum (`super-admin`, `admin`, `user`).
  - Read-mostly `UserResource` directory (`/admin/users`).
  - ULID `public_id` column on `users` table with automatic model generation.
  - `RolesSeeder` and env-validated `SuperAdminSeeder` (refuses to seed without `ADMIN_EMAIL` and `ADMIN_PASSWORD`).
- Configured Redis (`predis/predis`) for cache, queue, and session storage, and MariaDB as primary database.
- Added Laravel Sanctum v4.5 (`personal_access_tokens`) in preparation for Phase 5 Developer API.
- Configured quality gates: Laravel Pint, Larastan level 7 covering both `app/` and `modules/`, Pest 5 with Architecture boundary tests (`tests/Arch/ArchitectureTest.php`), and GitHub Actions CI (`.github/workflows/ci.yml`).
- Established living documentation in `docs/` including Roadmap, Progress Log, Architecture Overview, Module Catalog, Core Module docs, Local Development guide, Deployment outline, and ADRs 0001–0005.

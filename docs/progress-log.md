# Progress Log

Chronological engineering log updated after every completed milestone.

---

## 2027-01-02 — Comprehensive Codebase Audit & 5-Phase Incremental Refactoring

- **Status:** Verified (Pint, Larastan Level 7, 152/152 Pest tests / 8,982 assertions, Independent EGM Audit PASS, Browser Runtime Check PASS)
- **Completed:**
  - **Phase 1 (Security):** Fixed 11× duplicate email verification listeners, DNS IPv4/IPv6 + redirect SSRF, 4 Critical IDORs (`SubjectStats`, Slack takeover, Campaign link attach, AI insights), Sanctum token ability enforcement, Billing callback/webhook integrity, splash/pixel ownership, and DOM allowlist `SafeHtmlSanitizer`.
  - **Phase 2 (Performance & DB):** Eliminated redirect hot-path SQL storm, 2× N+1 in `CachedEloquentLinkRepository`, `RecordAnalyticsHitJob` lost-update race, 50k-row in-memory CSV export, pre-cache `Schema::hasTable()` queries, and added `2027_01_02_000001_harden_relational_integrity_and_indexes.php` (11 composite indexes, 12 FKs, Billing `restrictOnDelete`).
  - **Phase 3 (Architecture):** Eliminated all 16 cross-module concrete imports behind Contracts/aliases/providers, locked 6 wildcard `*` dependencies in `composer.json`, cleaned 6 scaffold `/api/v1/*` routes, and hardened `tests/Arch/ArchitectureTest.php` across all 20 modules (8,156+ arch assertions).
  - **Phase 4–5 (DRY & SOLID):** Extracted `HasPublicId`, `ResolvesAuthenticatedUser`, `FilesystemCleaner`, and `MoneyData::fromMajorDecimalString()`; removed hardcoded URLs/magic constants; added public endpoint throttling (`throttle:*`), locked `BioPageEditor::$publicId`, combined `LinkManager` stats query, and wired `WorkspaceContext` into `AiCopilotWorkspace`.

---

## 2027-01-01 — Zero-Terminal 2-Stage Web Installer & GitHub Actions CI Restoration

- **Status:** Verified
- **Completed:**
  - Built **Stage 1** (`public/index.php` fast-path guard + `bootstrap/web_installer.php`) enabling browser-only `composer install --no-dev`, live PDO testing, Redis `AUTH`/`PING` auto-detection (`file`/`database` fallback), `0600` atomic `.env` + 32-byte `APP_KEY` creation, and HMAC-bound CSRF with zero runtime overhead once `storage/app/installed.lock` exists.
  - Upgraded **Stage 2** (`modules/System`): `RedirectToInstallerIfUninstalled`, empty-DB-safe `ApplyActiveLocale`, pre-migration `flock()`, transactional Super Admin creation + immediate `installed.lock`, automatic `storage:link` + `filament:assets` + `optimize:clear`, and inline-CSS fallback in `install.blade.php`.
  - Tracked compiled `public/build/` assets (~570 KB) in Git for zero-Node.js hosting panels and restored `.github/` tracking so GitHub Actions CI runs automatically.
  - Resolved all Critical/High/Medium findings from independent **EGM Security Audit** (`egm-design`).
- **Verification evidence:**
  - `php -l public/index.php`, `php -l bootstrap/web_installer.php`, `vendor/bin/pint --test` → Passed (`0` violations).
  - `composer analyse` → Passed at **Level 7** (`0` errors).
  - `php artisan test` → **142/142 tests passed** (`1,736+` assertions).

---

## 2027-01-01 — Post-Phase 7 Enhancement: Universal Git Management Integration (`modules/System`) & CI Upgrade

- **Status:** Verified
- **Approved scope:** Extend `modules/System` with hardened Git deployment & rollback primitives adapted from `maccpro/universal-git-management` (`in_place` + `atomic_symlink` strategies, SSH deploy key manager, stateless fail-closed GitHub/GitLab push webhooks, Filament `/admin/git-deployments`, CLI commands) + upgrade `.github/workflows/ci.yml` & `composer.json` Larastan memory limit + EGM plugin independent audit.
- **Completed:**
  - Added `system_git_deployments` & `system_git_deployment_steps` migration, 4 backed enums, 3 SOLID contracts, 5 DTOs, `SymfonyProcessRunner`, `ProcessGitEngine`, `DeploymentStateMachine`, `LaravelPipelineAdapter`, `InPlaceGitStrategy`, `AtomicSymlinkStrategy`, `SshDeployKeyGenerator`, `GitSettings`, `GitDeploymentOrchestrator`, `RunGitDeploymentJob`, `TriggerGitDeploymentAction`, `RollbackGitDeploymentAction`, stateless `GitWebhookController`, `super-admin`-only Filament `GitDeploymentsPage`, and CLI commands (`system:git-status`, `system:git-deploy`, `system:git-rollback`).
  - Upgraded `.github/workflows/ci.yml` (pinned `actions/cache@v4.3.0` SHA, `sodium`/`pdo_sqlite`/`sqlite3`, `timeout-minutes: 20`, `workflow_dispatch`, live MariaDB 11.4 + Redis 7 probe) and `composer.json` (`phpstan analyse --memory-limit=1G`).
  - Completed independent **EGM Plugin Audit** (`egm-design` + `egm-codebase-details`) and resolved every Critical, High, Medium, and Low finding (rollback path containment, read-only `base_path`, SSRF & leading-dash SSH validation, `pruneOldReleases` retention fix, post-activation `queue:restart`, non-detached rollback, byte-safe secret-redacted logs, stateless webhook replay/event/branch-delete guards).
- **Verification evidence:**
  - `php artisan migrate:fresh --seed` → 30 migrations + 8 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (`0` violations).
  - `composer analyse` → Passed at **Level 7** (`0` errors across `app/` and all 20 modules).
  - `php artisan system:git-status` & `--help` on `system:git-deploy` / `system:git-rollback` → Passed.
  - `npm run build` → Vite Plus bundle built in 1.07s.
  - `php artisan test` → **140/140 tests passed** (`1,720` assertions, incl. real bare Git repo `in_place` + `atomic_symlink` deploy/rollback tests, webhook/RBAC tests, and 20-module Arch tests).

---

## 2027-01-01 — Phase 7: Hardened Web Installer, Ed25519-Signed 1-Click Updater, System Health & Production Readiness

- **Status:** Verified (All 8 Phases & 26 Features Complete)
- **Approved scope:** Phase 7 per `implementation_plan.md` (`modules/System`, 20-module Arch tests, complete production deployment runbook, OWASP/ADR-0005 security audit, EGM plugin independent audit).
- **Completed:**
  - Built **`modules/System`** (`priority: 1`, 20th module):
    - `system_update_logs` audit migration, `UpdateStatus` enum (`checking`, `backing_up`, `applying`, `completed`, `rolled_back`, `failed`), `ReleaseManifestData` (`jph-release-v2` canonical payload binding `download_url` & `release_notes`), `RequirementCheckData` & `HealthCheckData` DTOs, `ReleaseVerifier` / `ArchiveExtractor` / `EnvironmentWriter` contracts.
    - Hardened Web Installer (`/install`, `throttle:10,1`, optional `INSTALLER_TOKEN`, `EnsureNotInstalled` dual-gate lockout returning HTTP `404` when `installed.lock` exists or a `super-admin` exists and failing closed on production DB outages, `SystemRequirementsChecker`, atomic whitelisted `0600` `SafeEnvWriter`, `RunWebInstallAction`).
    - ADR-0005 Ed25519-Signed 1-Click Updater (`Ed25519ReleaseVerifier`, `SafeZipArchiveExtractor`, `SystemBackupService`, `SystemVersionResolver`, `CheckForUpdatesAction`, `ApplySignedUpdateAction` with `Cache::lock`, streamed download byte cap, index-based chunk-counted Zip-Bomb/Zip-Slip/duplicate/symlink protection, maintenance mode `down`/`up`, atomic temp-file/rename overlay, `0600` pre-update backup, automatic migration + file rollback on failure, `queue:restart` & `opcache_reset()`).
    - `SystemHealthAuditor` (9 live checks incl. `APP_KEY` & `storage/` writability), Filament 5 `SystemFilamentPlugin` (`/admin/system-health` + `super-admin`-only `/admin/system-updater` with `#[Locked]` manifest state), and CLI commands `system:sign-release` & `system:install-lock`.
  - Reserved `install` slug in `modules/Link/config/config.php`, documented `INSTALLER_TOKEN` & updater env vars in `.env.example`, and expanded `tests/Arch/ArchitectureTest.php` dynamically across all **20 active modules**.
  - Finalized `docs/setup/deployment.md`, `docs/setup/security-audit.md`, `docs/modules/system.md`, `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md`, `ADR-0005`, and `CHANGELOG.md`.
  - Completed independent **EGM Plugin Audit** (`egm-design` + `egm-codebase-details`) and resolved every Critical, High, Medium, and Low finding prior to final sign-off.
- **Verification evidence:**
  - `php artisan module:list` → **20 modules enabled** (`Core [0]` … `System [1]` … `Link [99]`).
  - `php artisan migrate:fresh --seed` → 29 migrations + 8 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse --memory-limit=1G` → Passed at **Level 7** (0 errors across `app/` and all 20 modules).
  - `php artisan test` → **134/134 tests passed** (1,630 assertions, incl. 20-module Arch tests & EGM-hardened installer/updater security assertions).
  - `npm run build` → Vite Plus bundle built in 1.07s.
  - Live browser E2E on `http://url-shortener.test` → `/install` returned HTTP `404 Not Found` (locked), `/up` returned HTTP `200 OK`, `/` rendered HTTP `200 OK` with 0 console errors and 0 failed network assets.
- **Next step:** Ready for production deployment to JoypurHost Custom Web Panel following `docs/setup/deployment.md`.

---

## 2027-01-01 — Phase 6: Blog, Custom Pages, Help Center, Easy Translation, Themes, Safe Template Editor & Ads

- **Status:** Verified
- **Approved scope:** Phase 6 per `implementation_plan.md` (`modules/Localization`, `modules/Appearance`, `modules/Cms`, homepage integration, 19-module Arch tests).
- **Completed:**
  - Extended **`modules/Core`** with `Feature::Blog`, `Feature::HelpCenter`, `Feature::Advertisements`; reserved `blog`, `help`, `locale`, `pages`, `theme-scheme` slugs in `modules/Link`; registered `ApplyActiveLocale` web middleware in `bootstrap/app.php`.
  - Built **`modules/Localization`** (`priority: 1`): `languages` & `translations` tables, plain-array Redis-cached `TranslationManager`, `t_ui()` helper, `ApplyActiveLocale` middleware, `/locale/{code}` switcher, `LocalizationSeeder` (`en` + `bn`), Filament `LanguageResource` & `TranslationResource` (with JSON bulk import).
  - Built **`modules/Appearance`** (`priority: 2`): `themes` & `ad_slots` tables, 3 color schemes (`default`/`light`/`dark`), child-theme token inheritance, ADR-0005 `ThemeCssSanitizer` & `SafeHtmlSanitizer` (defense-in-depth at both write and read time — zero Blade/PHP/XSS execution), `/theme-scheme/{scheme}` switcher, `AdSlot` auto-hiding for paid plans via `EntitlementChecker`, `AppearanceSeeder`, and Filament Safe Template Editor (`ThemeResource` + `AdSlotResource`).
  - Built **`modules/Cms`** (`priority: 3`): 5 tables (`cms_blog_categories`, `cms_blog_posts`, `cms_pages`, `cms_help_categories`, `cms_help_articles`), `SafeMarkdownRenderer` (strips raw HTML/unsafe links), `/blog`, `/blog/category/{slug}`, `/blog/{slug}`, `/help` (with search & rate-limited feedback), `/pages/{slug}`, `CmsDefaultSeeder`, and 5 Filament resources.
  - Integrated public navigation, language switcher, scheme switcher, theme CSS variables, ad slots, and dynamic footer pages into `resources/views/welcome.blade.php`; expanded `tests/Arch/ArchitectureTest.php` dynamically across all 19 active modules.
- **Verification evidence:**
  - `php artisan module:list` → **19 modules enabled** (`Core [0]` … `Link [99]`).
  - `php artisan migrate:fresh --seed` → 28 migrations + 8 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse --memory-limit=1G` → Passed at **Level 7** (0 errors across `app/` and all 19 modules).
  - `php artisan test` → **129/129 tests passed** (1,499 assertions, 21.6s).
  - `npm run build` → Vite Plus bundle built in 1.52s.
  - Live browser E2E on `http://url-shortener.test` → verified `/` (Bangla ↔ English live switch, Dark ↔ Auto live scheme switch), `/blog`, `/help`, and `/pages/privacy-policy` — all HTTP 200 with 0 console/asset errors.
- **Next step:** Prepare Phase 7 implementation plan (Hardened Web Installer, Ed25519-Signed 1-Click Updater with Pre-Update Backup & Automatic Rollback per ADR-0005, Final Security Audit & Production Deployment Runbook) and request approval.

---

## 2027-01-01 — Phase 5: Developer REST API v1, Slack/Zapier/WordPress Integrations, AI Copilot & Social Logins

- **Status:** Verified
- **Approved scope:** Phase 5 per `implementation_plan.md` (`modules/Identity`, `modules/Developer`, `modules/Integration`, `modules/AiCopilot`, WordPress companion plugin, 16-module Arch tests).
- **Completed:**
  - Extended **`modules/Core`** with `Feature::AiCopilot`, `Feature::Integrations`, `Feature::SocialLogins`; exempted `webhooks/integrations/*` from CSRF in `bootstrap/app.php`; reserved `ai-copilot`, `auth`, `developer`, `integrations` slugs in `modules/Link`.
  - Built **`modules/Identity`** (`priority: 3`): `social_accounts` table, Google/Facebook/X (OAuth 2.0 + PKCE S256) providers, session `state` CSRF validation, `HandleSocialCallbackAction` enforcing `Feature::PrivateMode` & `Feature::Registration`, conditional login buttons on `/login`, and Filament `/admin/social-auth-settings`.
  - Built **`modules/Developer`** (`priority: 5`): Sanctum REST API v1 (`/api/v1/me`, `/api/v1/domains`, `/api/v1/links` CRUD + `/stats`, `/api/v1/openapi.json`), `EnsureApiAccess` middleware (`Feature::Api` + `PlanFeature::ApiAccess`), `/developer` Livewire API Key Manager, and Filament `/admin/api-tokens`.
  - Built **`modules/Integration`** (`priority: 5`) + **`integrations/wordpress/joypurhost-shortener/`**: `webhook_endpoints`, `webhook_deliveries`, `slack_installations`, queued SSRF-checked HMAC-signed `DeliverWebhookJob` on `LinkCreated`/`LinkClicked`, Zapier REST Hooks (`/api/v1/hooks/*`), fail-closed signed Slack `/shorten` slash command (`/webhooks/integrations/slack/command`), `/integrations` UI, Filament admin, and zero-hardcoded WordPress companion plugin.
  - Built **`modules/AiCopilot`** (`priority: 5`): `ai_credit_ledgers`, `ai_usage_logs`, OpenAI / Google Gemini / Anthropic Claude strategy providers, atomic `AiCreditMeter` (`DB::transaction()` + `lockForUpdate()`, per-minute rate limit, automatic refund on upstream error), `GenerateSlugSuggestionsAction`, `GenerateBioDraftAction`, `GenerateClickInsightsAction`, `/ai-copilot` workspace, and Filament `/admin/ai-usage-logs` + `/admin/ai-settings`.
  - Expanded `tests/Arch/ArchitectureTest.php` dynamically across all 16 active modules.
- **Verification evidence:**
  - `php artisan module:list` → **16 modules enabled** (`Core [0]` … `Link [99]`).
  - `php artisan migrate:fresh --seed` → 25 migrations + 5 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse --memory-limit=1G` → Passed at **Level 7** (0 errors across `app/` and all 16 modules).
  - `php artisan test` → **121/121 tests passed** (1,210 assertions, 19.8s).
  - `npm run build` → Vite Plus bundle built in 1.08s.
  - Live browser E2E on `http://url-shortener.test` → `/api/v1/openapi.json` (HTTP 200, OpenAPI 3.1.0 JSON) & `/login` (HTTP 200, 0 console/asset errors).
- **Next step:** Prepare Phase 6 implementation plan (Blog, Custom Pages, Help Center, Easy Translation DB Language Manager, 3-Scheme Themes + Child Themes + Safe Template Editor, Ads) and request approval.

---

## 2027-01-01 — Phase 4: SaaS Billing, Quotas, Invoices & Payment Gateways (PayPal, bKash, Bank Transfer)

- **Status:** Verified
- **Approved scope:** Phase 4 per `implementation_plan.md` (`modules/Billing`, integer minor-unit money, plan quotas & feature entitlements across all 8 resource modules, PayPal REST v2, bKash Tokenized, Bank Transfer manual approval, immutable invoices, verified idempotent webhooks, `/pricing` & `/billing` UI, Filament 5 admin, 12-module Arch tests).
- **Completed:**
  - Extended **`modules/Core`** with `Feature::SaasBilling`, exempted `webhooks/billing/*` from CSRF in `bootstrap/app.php`, and reserved `billing`, `pricing`, `invoices`, `webhooks` slugs in `modules/Link/config/config.php`.
  - Built **`modules/Billing`** (`priority: 1`):
    - 5 normalized tables (`plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events`) using `BIGINT UNSIGNED` minor-unit amounts and `MoneyData` (zero float arithmetic).
    - `EntitlementChecker` (`PlanEntitlementChecker`) wired across `Link`, `QrCode`, `BioPage`, `Domain`, `Campaign`, `Pixel`, `Splash`, and `Team` creation Actions with zero cross-module model imports.
    - Strategy-pattern `PaymentGateway` (`PaymentGatewayManager`) implementing `PayPalGateway` (Orders v2 + `verify-webhook-signature`), `BkashGateway` (Tokenized Checkout v1.2.0-beta + HMAC-SHA256 `X-Bkash-Signature`), and `BankTransferGateway` (private receipt upload + admin Approve/Reject with audit trail).
    - Atomic transactional Actions (`StartCheckoutAction`, `CompletePaymentAction`, `ApproveBankTransferAction`, `RejectBankTransferAction`, `CancelSubscriptionAction`, `ProcessWebhookAction`) with `lockForUpdate()`, unique `idempotency_key`, sequential `InvoiceNumberGenerator` (`JPH-YYYY-NNNNNN`), and `DB::afterCommit()` events.
    - `BillingPlanSeeder` (idempotent Free Starter / Pro Growth / Business Unlimited plans).
    - Customer UI (`/pricing`, `/billing`, `/billing/invoices/{publicId}`, `/billing/receipts/{publicId}`) and Filament 5 `BillingFilamentPlugin` (`/admin/plans`, `/admin/subscriptions`, `/admin/invoices`, `/admin/payment-transactions`, `/admin/billing-settings` with encrypted secrets).
  - Expanded `tests/Arch/ArchitectureTest.php` dynamically across all 12 active modules.
  - Caught and fixed a live browser bug on `/pricing` where standalone public pages without Livewire scripts did not execute Alpine directives for the Monthly/Yearly toggle; replaced with a zero-dependency accessible toggle + Tailwind `hidden` classes and re-verified live.
- **Verification evidence:**
  - `php artisan module:list` → 12 modules enabled (`Core [0]`, `Analytics [1]`, `Billing [1]`, `Domain [1]`, `Team [1]`, `Moderation [2]`, `Pixel [2]`, `Splash [2]`, `BioPage [4]`, `Campaign [4]`, `QrCode [4]`, `Link [99]`).
  - `php artisan migrate:fresh --seed` → 22 migrations + 5 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse --memory-limit=1G` → Passed at **Level 7** (0 errors across `app/` and all 12 modules).
  - `php artisan test` → **110/110 tests passed** (896 assertions).
  - `npm run build` → Vite Plus production bundle built cleanly.
  - Live browser E2E on `http://url-shortener.test/pricing` → HTTP 200, all 3 seeded plans rendered, Monthly ↔ Yearly toggle verified interactively (prices & CTA `cycle=` params switch cleanly), 0 console/network errors.
- **Next step:** Prepare Phase 5 implementation plan (Developer REST API v1 + OpenAPI docs, Slack slash commands, Zapier REST hooks, outgoing webhooks, WordPress companion plugin, AI Copilot with metered monthly credits, and Social Logins) and request approval.

---

## 2027-01-01 — Phase 3: Teams, Custom Domains, Campaigns & Rotator, Targeting, UTMs, Splash/Overlays & Pixels

- **Status:** Verified
- **Approved scope:** Phase 3 per `implementation_plan.md` (`modules/Team`, `modules/Pixel`, `modules/Splash`, `modules/Campaign`, `modules/Domain` DNS verification, `modules/Link` targeting/UTMs/interstitials, `Core` Phase 3 feature flags, sidebar navigation, 11-module Arch boundary tests).
- **Completed:**
  - Extended **`modules/Core`**: added `Feature::GeoTargeting`, `Feature::DeviceTargeting`, `Feature::CustomDomains`, `Feature::SplashPages`, and `Feature::Pixels`.
  - Built **`modules/Team`**: `workspaces`, `workspace_members`, `workspace_invitations` (SHA-256 hashed one-time invite tokens), `WorkspaceContext` (`SessionWorkspaceContext`), `WorkspaceRole` (`owner`, `admin`, `editor`, `viewer`), `WorkspacePermission` (`view`, `edit`, `delete`, `manage_team`), Actions, `/team` Livewire `TeamManager`, `/invitations/{token}`, and Filament `WorkspaceResource` (`/admin/workspaces`).
  - Extended **`modules/Domain`**: custom domain verification columns (`workspace_id`, `verification_token`, `verification_method`, `last_checked_at`, `verification_error`), `DnsVerifier` (`NativeDnsVerifier` for TXT & CNAME), `DomainPolicy`, `AddCustomDomainAction`, `VerifyCustomDomainAction`, `DeleteCustomDomainAction`, `DomainResolver::availableForUser()`, and Livewire `CustomDomainManager` (`/domains`).
  - Built **`modules/Pixel`**: `pixels` table, `PixelProvider` enum covering **16 providers** with strict anti-XSS ID regex validation, `PixelResolver`, `PixelSnippetRenderer`, `PixelPolicy`, Actions, Livewire `PixelManager` (`/pixels`), and Filament `PixelResource` (`/admin/pixels`).
  - Built **`modules/Splash`**: `splash_pages` table, `SplashKind` (`splash`/`overlay`), 5 `OverlayType` presets (`message`, `coupon`, `contact`, `poll`, `newsletter`), `DefaultMediaPageDetector` (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify), `SplashResolver`, `SplashPagePolicy`, Actions (with `UrlSafetyChecker` on CTA URLs), Livewire `SplashManager` (`/splash-pages`), and Filament `SplashPageResource` (`/admin/splash-pages`).
  - Built **`modules/Campaign`**: `campaigns` & `campaign_links` tables, `RotatorMode` (`sequential` atomic cursor / `weighted` split), `CampaignPolicy`, Actions (`ResolveRotatorAction` using `LinkRepository` contract only), public `/c/{slug}` Hub, `/r/{slug}` Rotator, `/campaigns` Livewire `CampaignManager`, `/campaigns/{publicId}/analytics` & CSV export, and Filament `CampaignResource` (`/admin/campaigns`).
  - Extended **`modules/Link`**: `workspace_id`, `custom_params`, `splash_page_id`, `auto_media_splash`, `link_targeting_rules`, `link_pixels`; `TargetingEngine` (Country+State → Country → Device with feature-flag gates); `UrlParameterMerger` (preserves existing query & `#fragment`); workspace-aware `LinkPolicy`; interstitial renderer (`link::interstitial`) for Splash/Overlay/Auto-Media/Pixels; enhanced `LinkManager` Livewire UI; expanded `tests/Arch/ArchitectureTest.php` dynamically across all 11 modules.
- **Verification evidence:**
  - `php artisan module:list` → 11 modules enabled (`Core [0]`, `Analytics [1]`, `Domain [1]`, `Team [1]`, `Moderation [2]`, `Pixel [2]`, `Splash [2]`, `BioPage [4]`, `Campaign [4]`, `QrCode [4]`, `Link [99]`).
  - `php artisan migrate:fresh --seed` → 21 migrations + 4 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse --memory-limit=1G` → Passed at **Level 7** (0 errors across `app/` and all 11 modules).
  - `php artisan test` → **102/102 tests passed** (779 assertions, 12.4s).
  - `npm run build` → Vite Plus production bundle built in 773ms.
  - Live browser E2E on `http://url-shortener.test` → Campaign Hub (`/c/joypurhost-launch`), Splash/Overlay Coupon (`/jph-splash`), and YouTube Auto-Media (`/jph-media`) all returned HTTP 200 with zero console/asset errors.
- **Next step:** Prepare Phase 4 implementation plan (SaaS Plans & Quotas, PayPal, bKash Tokenized, Bank Transfer manual approval, Invoices, Verified Idempotent Webhooks) and request approval.

---

## 2027-01-01 — Phase 2: Analytics, Advanced QR Generator & Bio Pages

- **Status:** Verified
- **Approved scope:** Phase 2 per `implementation_plan.md` (`modules/Analytics`, `modules/QrCode`, `modules/BioPage`, Link analytics hook, sidebar navigation, 7-module Arch boundary tests).
- **Completed:**
  - Installed `endroid/qr-code` v6.4.2, `matomo/device-detector` v6.6.0, and `maxmind-db/reader` v1.15.0; linked `public/storage`.
  - Built **`modules/Analytics`**: `analytics_hits` (daily HMAC-SHA256 visitor hashing without storing raw IPs) + `analytics_daily_stats` (ISO `YYYY-MM-DD` rollups compatible across MariaDB and SQLite), `MaxMindGeoIpResolver` (graceful offline fallback), `MatomoUserAgentParser` (with bounded 512-entry memoization cache + bot filtering), queued `RecordAnalyticsHitJob`, `EloquentAnalyticsReader`, RFC-4180 `CsvExportResponder` (`league/csv`), reusable `<livewire:analytics::subject-stats />` dashboard (7d/30d/90d charts & breakdowns), Filament `PlatformTrafficWidget`, and wired `LinkClicked` → `RecordLinkAnalyticsHit` + `/links/{publicId}/analytics` & CSV export.
  - Built **`modules/QrCode`**: `qr_codes` table, 9-type `QrPayloadBuilder` (`url`, `text`, `email`, `sms`, `phone`, `wifi`, `vcard`, `geo`, `event`), `EndroidQrRenderer` (GD-native SVG/PNG, hex colors, block shapes, labels, raster logo embedding with auto-`H` error correction), dynamic QR mode + `/q/{publicId}` scan tracking, `/qr-codes/{publicId}/download/{svg|png}`, Livewire `QrCodeManager` with live SVG preview, strict `QrCodePolicy`, and Filament `QrCodeResource`.
  - Built **`modules/BioPage`**: `bio_pages` + `bio_blocks` tables, 8 block types (`link`, `social`, `heading`, `text`, `image`, `video` with YouTube/Vimeo embed whitelist, `contact`, `divider`), 5 theme presets + custom colors/gradients/button shapes, atomic block reordering, public `/@{slug}` & tracked outbound `/@{slug}/go/{blockPublicId}`, Livewire `BioPageManager` & `BioPageEditor` with live mobile preview, strict `BioPagePolicy`, and Filament `BioPageResource`.
  - Elevated `modules/Link` priority to `99` so `GET /{slug}` always registers last after all other modules; expanded `tests/Arch/ArchitectureTest.php` dynamically across all 7 modules.
- **Verification evidence:**
  - `php artisan module:list` → 7 modules enabled (`Core [0]`, `Analytics [1]`, `Domain [1]`, `Moderation [2]`, `BioPage [4]`, `QrCode [4]`, `Link [99]`).
  - `php artisan migrate:fresh --seed` → 15 migrations + 4 seeders passed on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse` → Passed at **Level 7** (0 errors across `app/` and all 7 modules).
  - `php artisan test` → **86/86 tests passed** (463 assertions, 14.3s).
  - `npm run build` → Vite Plus production bundle built in 777ms.
  - Live browser E2E on `http://url-shortener.test` → QR Share page (`/q/...`) rendered inline SVG + Download SVG/PNG buttons (HTTP 200, 0 errors); Bio Profile (`/@joypurhost-demo`) rendered themed profile + tracked outbound link buttons (HTTP 200, 0 errors).
- **Next step:** Prepare Phase 3 implementation plan (Teams & Workspaces, User Custom Domains + DNS verification, Campaigns & Link Rotator, Geo/Device Targeting, Custom Params & UTMs, Splash/Overlay/Media Pages, Pixel Tracking) and request approval.

---

## 2027-01-01 — Phase 1: Core Link Shortener, System Domains & Moderation

- **Status:** Verified
- **Approved scope:** Phase 1 per `implementation_plan.md` (`modules/Domain`, `modules/Moderation`, `modules/Link`, Redirect Engine, Livewire UI, Private Service Mode & Registration enforcement).
- **Completed:**
  - Built **`modules/Domain`**: `domains` table (ULID `public_id`, lowercase host normalization, single-default invariant, Phase 3 custom-domain columns), `DomainResolver` contract, Redis-cached `CachedEloquentDomainResolver` (plain-array serialization safe under Laravel 13 `allowed_classes => false`), `SystemDomainSeeder` (derived from `APP_URL`), and Filament 5 `DomainFilamentPlugin` + `DomainResource` (`/admin/domains`).
  - Built **`modules/Moderation`**: `blacklist_rules` table (`domain`, `tld`, `keyword`, `regex`), `DefaultUrlSafetyChecker` (HTTP/HTTPS scheme enforcement, SSRF/loopback/private-IP guard, platform redirect-loop prevention, cached blacklist evaluation), Strategy-pattern `CaptchaVerifier` (`none`, `reCAPTCHA v3`, `Cloudflare Turnstile`, encrypted secret key storage, fail-closed HTTP checks), and Filament 5 `ModerationFilamentPlugin` (`BlacklistRuleResource`, `ManageModerationSettings`).
  - Built **`modules/Link`**: `links` table, `RandomBase62SlugGenerator` (collision-safe, reserved-slug aware), Redis-cached `CachedEloquentLinkRepository` (plain-array serialization), single-source-of-truth Actions (`CreateShortLinkAction`, `UpdateShortLinkAction`, `DeleteShortLinkAction`, `ResolveRedirectAction`), strict `LinkPolicy`, async `LinkClicked` event + queued `IncrementLinkClickCount` listener, catch-all redirect engine (`GET /{slug}`), rate-limited password unlock (`/l/{publicId}/unlock`), `410 Gone` states, Livewire 4 `GuestShortener` (homepage + Anonymous Last-10 History via SHA-256 hashed `HttpOnly` cookie token) & `LinkManager` (`/dashboard`, `/links`), and Filament 5 `LinkFilamentPlugin` + `LinkResource` (`/admin/links`).
  - Enforced `Feature::PrivateMode` and `Feature::Registration` server-side via `EnsureRegistrationEnabled` middleware.
  - Hardened Redis DTO caching (`DomainData::toArray/fromArray`, `LinkData::toArray/fromArray`) after live browser smoke testing caught Laravel 13's `allowed_classes => false` Redis unserialize protection.
  - Expanded `tests/Arch/ArchitectureTest.php` to enforce zero cross-module Eloquent model imports across `Core`, `Domain`, `Moderation`, `Link`, and `App`.
- **Verification evidence:**
  - `php artisan module:list` → `[Enabled] Core [0], Domain [1], Moderation [2], Link [3]`.
  - `php artisan migrate:fresh --seed` → 12 migrations + 4 seeders (`Roles`, `Core`, `Domain`, `SuperAdmin`) passed cleanly on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 violations).
  - `vendor/bin/phpstan analyse` → Passed at **Level 7** (0 errors across `app/` and all 4 modules).
  - `php artisan test` → **77/77 tests passed** (316 assertions, 7.96s).
  - `npm run build` → Vite Plus production bundle built in 719ms.
  - Live browser verification on `http://url-shortener.test` (real MariaDB + Redis) → anonymous URL shortening succeeded (HTTP 200), rendered short URL ready card + Last-10 history with zero console errors; `/admin` redirected cleanly to `/admin/login`.
- **Next step:** Prepare Phase 2 implementation plan (Queued Click Analytics + GeoIP/Device Rollups, Advanced QR Generator, Bio Profile / Link-in-Bio) and request approval.

---

## 2027-01-01 — Phase 0: Foundation & Modular Monolith Bootstrap

- **Status:** Verified
- **Approved scope:** Phase 0 foundation per `implementation_plan.md` (JoypurHost internal SaaS, custom web panel hosting).
- **Completed:**
  - Verified local runtime: PHP 8.6.1 (Herd 2.4.1, `http://url-shortener.test`), Composer 2.11.4, Node 26.11.1, DBngin MariaDB 12.3.2, DBngin Redis.
  - Created local MariaDB databases `url_shortener` and `url_shortener_test`.
  - Scaffolded Laravel 13.49.0 (Livewire 4.4.14 starter kit, Fortify 1.45 with 2FA & Passkeys, Flux 2.22, Tailwind CSS 4, Vite Plus, Pest 5.5).
  - Installed and configured `nwidart/laravel-modules` v13.7.0, `mhmiton/laravel-modules-livewire` v7.0.0, `filament/filament` v5.12.7, `spatie/laravel-permission` 8.6.7, `laravel/sanctum` v4.5.0, `predis/predis` v3.9.0, and `pestphp/pest-plugin-arch` v5.0.
  - Enabled `wikimedia/composer-merge-plugin` to auto-merge `modules/*/composer.json`.
  - Built `modules/Core` shared kernel: `settings` migration, `SettingsRepository` contract, `CachedEloquentSettingsRepository` (group-cached in Redis, encrypted-at-rest support), `Feature` enum, `FeatureManager` contract, `SettingsFeatureManager`, helpers, `CoreSettingsSeeder`, `CoreFilamentPlugin`, and Filament `ManageSettings` page (`/admin/settings`).
  - Configured Filament 5 `/admin` panel with OCP-compliant `ModuleFilamentPluginDiscovery`, role-gated `User::canAccessPanel()` (`RoleName` enum), ULID `public_id` on `users`, read-mostly `UserResource`, `RolesSeeder`, and env-enforced `SuperAdminSeeder`.
  - Configured Larastan level 7 across `app/` and `modules/`, Laravel Pint, Pest + Architecture boundary tests, and GitHub Actions CI (`.github/workflows/ci.yml`).
  - Authored `AGENTS.md`, `CHANGELOG.md`, `docs/README.md`, `docs/roadmap.md`, `docs/architecture/*`, ADRs 0001–0005, `docs/modules/core.md`, and `docs/setup/*`.
- **Verification evidence:**
  - `php artisan about` → Laravel 13.49.0, PHP 8.6.1, MariaDB + Redis drivers confirmed.
  - `php artisan module:list` → `[Enabled] Core`.
  - Live Redis cache read/write via Predis → `cache=ok driver=redis client=predis`.
  - `php artisan migrate:fresh --seed` → 9 migrations + 3 seeders succeeded cleanly on MariaDB 12.3.2.
  - `vendor/bin/pint --test` → Passed (0 issues).
  - `vendor/bin/phpstan analyse` → Passed at Level 7 (0 errors across `app/` and `modules/`).
  - `php artisan test` → 55/55 tests passed (178 assertions, incl. `Core` module tests, Filament Livewire settings test, RBAC tests, Seeder safety tests, and Arch boundary tests).
  - `npm run build` → Vite Plus production bundle built in 957ms.
  - Browser smoke check on `http://url-shortener.test` (`/`, `/login`, `/register`, `/admin` → `/admin/login`, `/up`) → all rendered cleanly with HTTP 200 and zero console/asset errors.
- **Next step:** Prepare Phase 1 implementation plan (Core Link Shortener, Redirect Engine, System Domains, URL Validation & Captcha, Anonymous History, Private Service Mode) and request approval.

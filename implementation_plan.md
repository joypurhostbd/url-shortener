# Implementation Plan: Phase 5 — Developer REST API v1, Integrations (Slack, Zapier, WordPress), AI Copilot & Social Logins

## 1. Objective
- **User request:** Build Phase 5 of the JoypurHost URL Shortener internal SaaS on PHP 8.6 + Laravel 13 modular monolith:
  1. **Advanced API System (`modules/Developer`):** Sanctum API key management, versioned REST API v1 (`/api/v1/*`), per-plan entitlement & rate-limit enforcement, and OpenAPI 3.1 spec + interactive developer docs portal.
  2. **Slack, Zapier & WordPress Integrations (`modules/Integration` + `integrations/wordpress/`):** Signed Slack slash commands (`/shorten`), Zapier REST Hooks subscribe/unsubscribe, queued HMAC-signed outgoing webhooks for `link.created` and `link.clicked`, delivery logs, and a companion WordPress plugin.
  3. **AI Copilot (`modules/AiCopilot`):** Pluggable OpenAI, Google Gemini, and Anthropic Claude providers generating short-link slug suggestions, Bio Page copy drafts, and Click Analytics insights, strictly metered with atomic monthly credits (`PlanQuota::MonthlyAiCredits`), per-feature credit costs, and per-minute rate limits.
  4. **Social Logins (`modules/Identity`):** Instant OAuth 2.0 sign-in via Google, Facebook, and X (Twitter with PKCE), extending Fortify authentication while respecting `Feature::PrivateMode` and `Feature::Registration`.
- **Current behavior:** Phases 0–4 are verified and committed (`12` enabled modules, `110/110` Pest + Arch tests passing, Larastan Level 7 with `0` errors). Laravel Sanctum (`personal_access_tokens`) and Billing quotas/features (`PlanFeature::ApiAccess`, `PlanFeature::AiCopilot`, `PlanQuota::MonthlyAiCredits`) are already provisioned in the database and enums, ready for Phase 5.
- **Desired behavior:** All 4 new modules integrate cleanly into the modular monolith (`16` enabled modules), reuse existing single-source-of-truth Actions & Contracts with zero duplicate business logic, zero cross-module Eloquent model imports, zero hardcoded secrets/URLs, and full Filament 5 admin configurability.

---

## 2. Repository Findings
- **Application/framework versions (Verified):** PHP `8.6.1`, Laravel `13.49.0`, Sanctum `4.5.0`, Livewire `4.4.14`, Flux `2.22`, Filament `5.12.7`, `nwidart/laravel-modules` `13.7.0`, Pest `5.5` + Arch `5.0`, Larastan `3.16` (Level 7), Pint `1.33`.
- **Relevant architecture (Verified):**
  - `12` active modules (`Core [0]`, `Analytics [1]`, `Billing [1]`, `Domain [1]`, `Team [1]`, `Moderation [2]`, `Pixel [2]`, `Splash [2]`, `BioPage [4]`, `Campaign [4]`, `QrCode [4]`, `Link [99]`).
  - `User` already uses `Laravel\Sanctum\HasApiTokens` and `Spate\Permission\Traits\HasRoles`.
  - `modules/Billing` already defines `PlanFeature::ApiAccess`, `PlanFeature::AiCopilot`, and `PlanQuota::MonthlyAiCredits` (`25` Free / `500` Pro / `5000` Business).
  - `modules/Link` dispatches `LinkCreated(LinkData $link)` and `LinkClicked(...)` events — ideal decoupled hooks for `Integration` webhooks and Zapier REST Hooks.
  - `bootstrap/app.php` already exempts `webhooks/billing/*` from CSRF and renders JSON exceptions for `api/*`; we will extend CSRF exemption to `webhooks/integrations/*` for Slack slash commands.
  - `resources/views/pages/auth/login.blade.php` is the Fortify login view where conditional Social Login buttons will render only when at least one provider is enabled.
  - `modules/Link/config/config.php` needs `'developer'`, `'integrations'`, `'ai-copilot'`, `'auth'` added to `reserved_slugs`.
- **Working-tree state (Verified):** Branch `main`, clean working tree after commits `87d2b8c` and `2faa0dc`.
- **Facts / assumptions / unknowns:**
  - **Fact:** Using Laravel's native `Illuminate\Support\Facades\Http` for OpenAI/Gemini/Claude, OAuth2 (Google/Facebook/X with PKCE), Slack verification, and outgoing webhooks avoids PHP 8.6 third-party SDK incompatibilities and guarantees 100% deterministic `Http::fake()` testing.
  - **Fact:** Local environment has no live OpenAI/Gemini/Claude/Google/Facebook/X/Slack API keys; all credentials are stored encrypted at rest via `Core\Contracts\SettingsRepository` (with `.env` fallbacks) and managed in Filament 5 admin settings pages.

---

## 3. Scope

### In scope
1. **Incremental Host / Core / Link Enhancements:**
   - `modules/Core`: add `Feature::AiCopilot`, `Feature::Integrations`, `Feature::SocialLogins`.
   - `modules/Link`: extend `LinkRepository` contract with `findByPublicId(string $publicId): ?LinkData` and `paginateForUser(int $userId, ?int $workspaceId, int $perPage): LengthAwarePaginator` so `Developer` API never imports `Modules\Link\Models\Link`; reserve `developer`, `integrations`, `ai-copilot`, `auth` slugs.
   - `bootstrap/app.php`: exempt `webhooks/integrations/*` from CSRF verification.
   - `resources/views/pages/auth/login.blade.php`: render enabled Social Login buttons via `Identity` view partial.
   - `resources/views/layouts/app/sidebar.blade.php`: add `AI Copilot`, `Developer API`, and `Integrations` navigation items.
2. **`modules/Identity` (`priority: 3`):**
   - Migration `2027_01_01_090000_create_social_accounts_table.php`.
   - `SocialProvider` enum (`google`, `facebook`, `x`), `SocialUserData` DTO, `SocialOAuthProvider` contract, `GoogleOAuthProvider`, `FacebookOAuthProvider`, `XTwitterOAuthProvider` (OAuth 2.0 + PKCE S256), `SocialAuthManager`, `HandleSocialCallbackAction`.
   - `SocialAuthController` (`/auth/social/{provider}/redirect`, `/auth/social/{provider}/callback`), login button partial, Filament `IdentityFilamentPlugin` + `ManageSocialAuthSettings` (`/admin/social-auth-settings`).
3. **`modules/Developer` (`priority: 5`):**
   - Middleware `EnsureApiAccess` (checks `Feature::Api`, `EntitlementChecker::assertFeatureEnabled(..., PlanFeature::ApiAccess)`, rate limiting).
   - REST API v1 controllers (`/api/v1/me`, `/api/v1/domains`, `/api/v1/links` CRUD, `/api/v1/links/{publicId}/stats`, `/api/v1/openapi.json`) delegating 100% to existing Actions & Contracts (`LinkRepository`, `CreateShortLinkAction`, `UpdateShortLinkAction`, `DeleteShortLinkAction`, `DomainResolver`, `AnalyticsReader`).
   - Livewire `ApiKeyManager` (`/developer`) for creating scoped Sanctum tokens (plain text shown once), revoking tokens, and viewing OpenAPI / code examples.
   - Filament `DeveloperFilamentPlugin` + `ApiTokenResource` (`/admin/api-tokens`).
4. **`modules/Integration` (`priority: 5`):**
   - Migration `2027_01_01_090100_create_integrations_tables.php` (`webhook_endpoints`, `webhook_deliveries`, `slack_installations`).
   - `WebhookEventType` enum (`link.created`, `link.clicked`), `WebhookEndpoint`, `WebhookDelivery`, `SlackInstallation` models, `WebhookPolicy`.
   - Queued `DeliverWebhookJob` (SSRF check via `UrlSafetyChecker`, HMAC-SHA256 `X-JoypurHost-Signature`, 10s timeout, bounded retries, delivery logging) triggered by `LinkCreated` and `LinkClicked` listeners.
   - Zapier REST Hooks API (`/api/v1/hooks`, `/api/v1/hooks/subscribe`, `/api/v1/hooks/{publicId}` — Sanctum auth + SSRF URL check).
   - Signed Slack Slash Command endpoint (`POST /webhooks/integrations/slack/command` — fail-closed `v0=` HMAC-SHA256 + 5-minute replay check, delegates to `CreateShortLinkAction`).
   - Livewire `IntegrationManager` (`/integrations`), Filament `IntegrationFilamentPlugin` (`WebhookEndpointResource`, `ManageIntegrationSettings`).
   - Companion WordPress Plugin in `integrations/wordpress/joypurhost-shortener/` (`joypurhost-shortener.php`, `readme.txt`).
5. **`modules/AiCopilot` (`priority: 5`):**
   - Migration `2027_01_01_090200_create_ai_copilot_tables.php` (`ai_credit_ledgers`, `ai_usage_logs`).
   - Enums `AiProviderDriver` (`openai`, `gemini`, `claude`), `AiFeature` (`slug_suggestions`, `bio_generator`, `click_insights` with configurable credit costs).
   - Strategy contract `AiTextProvider` (`OpenAiProvider`, `GeminiProvider`, `ClaudeProvider`), `AiProviderManager`, atomic `AiCreditMeter` (`DB::transaction()` + `lockForUpdate()`, per-minute rate limit, automatic refund on upstream provider failure).
   - Actions `GenerateSlugSuggestionsAction`, `GenerateBioDraftAction`, `GenerateClickInsightsAction` (uses `AnalyticsReader` contract).
   - Livewire `AiCopilotWorkspace` (`/ai-copilot`), Filament `AiCopilotFilamentPlugin` (`AiUsageLogResource`, `ManageAiSettings`).
6. **Tests & Living Documentation:**
   - Feature tests for all 4 modules + `tests/Feature/Admin/Phase5AdminResourcesTest.php` + expand `tests/Arch/ArchitectureTest.php` to **16 modules**.
   - Docs: `docs/modules/{identity,developer,integration,ai-copilot}.md`, `docs/integrations/wordpress.md`, update `docs/modules/{core,link}.md`, `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md`, `docs/progress-log.md`, `CHANGELOG.md`, `walkthrough.md`.

### Out of scope
- Phase 6 features (Blog, Help Center, Easy Translation, 3-Scheme Themes + Safe Template Editor, Ads).
- Phase 7 features (Web Installer, Signed 1-Click Updater, Production Deployment Runbook).
- Live external API keys for OpenAI, Gemini, Claude, Google, Facebook, X, or Slack (all configured dynamically via Filament admin settings / `.env`).

---

## 4. Proposed Changes

| Step | File/module | Proposed change | Reason | Risk |
|---|---|---|---|---|
| 1 | `modules/Core`, `modules/Link`, `bootstrap/app.php` | Add 3 feature flags; add `LinkRepository` publicId/paginated lookup; reserve slugs; exempt `webhooks/integrations/*` from CSRF | Enable clean decoupled access for Phase 5 modules without model coupling | Low |
| 2 | `modules/Identity` (`priority: 3`) & `login.blade.php` | Scaffold module, `social_accounts` migration, Google/Facebook/X OAuth2+PKCE providers, callback action, login buttons partial, Filament settings | Instant social login respecting Private Service Mode & Registration flags | Medium (OAuth state/PKCE & account-linking security) |
| 3 | `modules/Developer` (`priority: 5`) | Scaffold module, Sanctum REST API v1 CRUD + stats + OpenAPI 3.1 JSON, `EnsureApiAccess` middleware, Livewire `/developer` key manager, Filament `/admin/api-tokens` | Expose versioned developer API reusing existing Actions | Low |
| 4 | `modules/Integration` (`priority: 5`) & `integrations/wordpress/` | Scaffold module, webhook/Slack tables, queued HMAC-signed `DeliverWebhookJob`, Zapier REST hooks, signed Slack slash command, `/integrations` UI, Filament admin, WP companion plugin | Automate link shortening & real-time event notifications safely | Medium (SSRF & Slack signature verification) |
| 5 | `modules/AiCopilot` (`priority: 5`) | Scaffold module, credit ledger & usage log tables, OpenAI/Gemini/Claude strategy providers, atomic `AiCreditMeter`, 3 generator Actions, `/ai-copilot` UI, Filament admin | Metered multi-provider AI copilot with rate limits & failure refund safety | Medium (credit concurrency & rate limits) |
| 6 | `resources/views/layouts/app/sidebar.blade.php`, `modules_statuses.json` | Register 4 new modules (`16` total) and add sidebar links | Discover all modules & expose customer navigation | Low |
| 7 | `modules/*/tests/Feature/*`, `tests/Feature/Admin/Phase5AdminResourcesTest.php`, `tests/Arch/ArchitectureTest.php` | Add comprehensive Phase 5 tests (`Http::fake()`, Sanctum, webhooks, credits, OAuth) and expand Arch tests to 16 modules | Independent verification of all Phase 5 requirements & boundaries | Low |
| 8 | `docs/*`, `CHANGELOG.md` | Document all 4 new modules + WordPress plugin, update roadmap, progress log, changelog | Maintain living documentation per `AGENTS.md` | Low |

---

## 5. Design and Compatibility
- **Design choice and rationale:**
  - **Zero Duplicate Domain Logic:** REST API v1 (`Developer`) and Slack Slash Commands (`Integration`) call the exact same `CreateShortLinkAction` / `UpdateShortLinkAction` / `DeleteShortLinkAction` as the Web UI — inheriting URL safety checks, SSRF guards, slug validation, plan quota checks, and `LinkCreated` event dispatching automatically.
  - **Zero Third-Party SDK Bloat:** Native Laravel `Http` client powers OpenAI, Gemini, Claude, Google/Facebook/X OAuth2, and outgoing webhooks, keeping PHP 8.6 + Laravel 13 dependencies lean and 100% testable with `Http::fake()`.
  - **Atomic Credit Metering with Rollback Safety:** `AiCreditMeter` reserves credits inside `DB::transaction()` + `lockForUpdate()` BEFORE calling the external AI API, and automatically refunds credits if the upstream HTTP call throws/fails — preventing both race-condition overspending and charging users for failed upstream errors.
- **API/interface compatibility:** All existing Phases 0–4 routes, contracts, tests, and UIs remain untouched and backward-compatible. `LinkRepository` only adds two new methods (`findByPublicId`, `paginateForUser`).

---

## 6. Security and Data Integrity
- **Authorization & Privacy:**
  - Every API v1 endpoint enforces Sanctum authentication, `Feature::Api`, `PlanFeature::ApiAccess`, per-minute throttling, and `LinkPolicy` / ownership checks (`403` for cross-user access).
  - Sanctum plain-text tokens are displayed once on creation and never stored in plain text.
  - Outgoing webhook endpoints (both custom and Zapier) are validated through `Moderation\Contracts\UrlSafetyChecker` both at registration time AND at delivery time to block SSRF / private IP / loopback attacks; webhook signing secrets are stored encrypted (`Crypt::encryptString`).
  - Slack slash commands require valid `X-Slack-Request-Timestamp` (within 300s) and `X-Slack-Signature` (`v0=HMAC-SHA256`, `hash_equals()`, fail-closed).
  - Social Login enforces cryptographic session `state` (and PKCE `code_verifier` for X/Twitter), blocks new account creation when `Feature::PrivateMode` is ON or `Feature::Registration` is OFF, and prevents linking unverified third-party emails to arbitrary accounts.
  - All external API keys/secrets (OpenAI, Gemini, Claude, Google, Facebook, X, Slack signing secret) are encrypted at rest via `Core\Contracts\SettingsRepository` (`encrypt: true`) and never exposed to client views or logs.

---

## 7. Database and Operations
- **Migration/backfill:** 3 purely additive migrations (`2027_01_01_090000_create_social_accounts_table`, `2027_01_01_090100_create_integrations_tables`, `2027_01_01_090200_create_ai_copilot_tables`). Zero destructive changes to existing tables.
- **Deployment order:** `composer dump-autoload`, `php artisan migrate`, `npm run build`, clear caches, ensure queue worker (`Supervisor`) is running for `DeliverWebhookJob`.
- **Production impact:** Local development only (`D:\url-shortener`); no production actions executed without explicit authorization.

---

## 8. Implementation Sequence
1. Extend `Core` (`Feature` enum), `Link` (`LinkRepository` + `reserved_slugs`), and `bootstrap/app.php` (CSRF exemption).
2. Scaffold and implement `modules/Identity` (`priority: 3`) + conditional Social Login buttons on `login.blade.php`.
3. Scaffold and implement `modules/Developer` (`priority: 5`) — REST API v1, OpenAPI 3.1 JSON, `/developer` UI, Filament `/admin/api-tokens`.
4. Scaffold and implement `modules/Integration` (`priority: 5`) — Webhooks, Zapier REST Hooks, Slack Slash Commands, `/integrations` UI, Filament admin, and `integrations/wordpress/joypurhost-shortener/` plugin.
5. Scaffold and implement `modules/AiCopilot` (`priority: 5`) — OpenAI/Gemini/Claude providers, atomic `AiCreditMeter`, 3 Actions, `/ai-copilot` UI, Filament admin.
6. Update `sidebar.blade.php`, run `composer dump-autoload`, verify 16 enabled modules via `php artisan module:list`.
7. Write Phase 5 feature tests + `Phase5AdminResourcesTest` + expand `tests/Arch/ArchitectureTest.php` to 16 modules.
8. Run full verification suite (`migrate:fresh --seed`, Pint, Larastan Level 7, Vite build, full Pest suite) + live browser E2E on `http://url-shortener.test` (`/api/v1/openapi.json` & `/login` / developer docs).
9. Update living documentation (`docs/*`, `CHANGELOG.md`, `walkthrough.md`) and create local Conventional Commits.

---

## 9. Verification Plan

| Check | Command/procedure | Expected evidence | Required? |
|---|---|---|---|
| Module discovery | `composer dump-autoload; php artisan module:list` | **16 modules enabled** (`Identity [3]`, `Developer [5]`, `Integration [5]`, `AiCopilot [5]`, `Link [99]`) | Yes |
| Migrations & seeders | `php artisan migrate:fresh --seed --no-interaction` | 25 migrations + 5 seeders pass on MariaDB 12.3.2 | Yes |
| Code style | `vendor\bin\pint --test` | Passed (`0` violations) | Yes |
| Static analysis | `vendor\bin\phpstan analyse --memory-limit=1G` | Passed at **Level 7** (`0` errors across `app/` & 16 modules) | Yes |
| Automated tests | `php artisan test` | All 110 existing + all new Phase 5 & 16-module Arch tests pass | Yes |
| Frontend build | `npm run build` | Clean Vite Plus bundle | Yes |
| Live browser E2E | Browser subagent on `http://url-shortener.test` (`/api/v1/openapi.json` & `/login`) | HTTP 200 OpenAPI JSON + clean login page, 0 console/asset errors | Yes |

---

## 10. Acceptance Criteria
- [ ] All 4 new modules (`Identity`, `Developer`, `Integration`, `AiCopilot`) are enabled (`16` total) and pass 16-module `ArchitectureTest` with zero cross-module model imports.
- [ ] REST API v1 (`/api/v1/me`, `/api/v1/domains`, `/api/v1/links` CRUD + `/stats`, `/api/v1/openapi.json`) authenticates via Sanctum, enforces `Feature::Api` + `PlanFeature::ApiAccess`, enforces `LinkPolicy` isolation, and reuses `Link` Actions without duplication.
- [ ] Slack slash command verifies `X-Slack-Signature` + replay window (fail-closed) and shortens links cleanly; Zapier REST Hooks + outgoing webhooks block SSRF URLs and deliver HMAC-signed payloads asynchronously on `LinkCreated`/`LinkClicked`.
- [ ] Companion WordPress plugin (`integrations/wordpress/joypurhost-shortener/`) is clean, dynamic (no hardcoded URLs/tokens), and targets `/api/v1/links`.
- [ ] AI Copilot supports OpenAI, Gemini, and Claude via `AiTextProvider`, enforces `PlanFeature::AiCopilot` + `PlanQuota::MonthlyAiCredits` + per-minute rate limits atomically, and refunds credits on upstream provider error.
- [ ] Social Login (Google, Facebook, X with PKCE) verifies OAuth `state`, creates/links `social_accounts`, and blocks unauthorized registration under `Feature::PrivateMode` or disabled `Feature::Registration`.
- [ ] All Filament 5 Phase 5 admin routes return `200` for `super-admin` and `403` for regular users.
- [ ] Pint (`0` violations), Larastan Level 7 (`0` errors), full Pest suite (100% pass), Vite build, live browser E2E, and living docs updates all pass.

---

## 11. Risks, Blockers, and Open Questions
- **External API keys:** Real OpenAI/Gemini/Claude/Google/Facebook/X/Slack credentials are not stored in the repository; all integrations are verified deterministically via `Http::fake()` matching official provider schemas, and live keys are configured dynamically via Filament admin settings (encrypted) or `.env`.

---

## 12. Approval
- **Plan status:** Approved
- **Approved scope:** Phase 5 — `modules/Identity`, `modules/Developer`, `modules/Integration`, `modules/AiCopilot`, WordPress companion plugin (`integrations/wordpress/joypurhost-shortener/`), 16-module Arch tests, and Living Documentation.
- **Approval evidence:** Explicitly approved by user (Sizar Babu) on 2027-01-01.

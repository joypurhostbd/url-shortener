# Implementation Plan: Phase 1 — Core Link Shortener, System Domains & Moderation

> **Status:** Approved · **Date:** 2027-01-01 · **Phase:** 1 of 7 · **Repo root:** `D:\url-shortener`

---

## 1. Objective

- **User request:** Implement Phase 1 of the JoypurHost URL Shortener SaaS using strict Laravel 13 Modular Monolith architecture, SOLID principles, zero duplicate code, dynamic relational design, and full verification.
- **Current behavior (Phase 0 Verified):** Laravel 13.49.0 + PHP 8.6.1 host shell with Fortify auth, Livewire 4 + Flux 2, Filament 5 `/admin`, `modules/Core` (cached encrypted settings & feature flags), MariaDB 12.3.2, Redis (Predis), Larastan Level 7, Pint, and 55/55 passing Pest + Arch tests. No link shortening, domain management, or URL moderation exists yet.
- **Desired behavior (Phase 1):**
  1. Administrators manage system short domains (`modules/Domain`), URL blacklist rules & Captcha settings (`modules/Moderation`), and all shortened links (`modules/Link`) inside Filament 5 `/admin`.
  2. Authenticated users shorten, customize (alias, domain, 301/302, password, expiry, click limit), manage, search, toggle, and delete their own links via a Livewire 4 + Flux 2 dashboard with strict ownership authorization.
  3. Anonymous guests can shorten URLs on the homepage (when `Feature::AnonymousShortening` is on and `Feature::PrivateMode` is off), protected by rate limiting and optional Captcha (`reCAPTCHA v3` or `Cloudflare Turnstile`), and view their **last 10 shortened links** (when `Feature::AnonymousHistory` is on).
  4. Visitors hitting `GET /{slug}` on any active system domain are served via a **Redis-cached redirect hot path** enforcing status, expiry, click caps, and password unlock, while emitting `LinkClicked` asynchronously (non-blocking click count increment + Phase 2 Analytics hook).
  5. **Private Service Mode** (`Feature::PrivateMode`) and **Registration toggle** (`Feature::Registration`) are enforced server-side on registration and anonymous shortening.

---

## 2. Repository Findings (Verified)

| Item | Finding | Confidence |
|---|---|---|
| Git state | Branch `main`, clean working tree (`b286c14`, `d7edeee`) | VERIFIED |
| Active modules | `[Enabled] Core` (`modules/Core/`) | VERIFIED |
| Auto-discovery | `App\Filament\Support\ModuleFilamentPluginDiscovery` auto-registers `Modules\{Name}\Filament\{Name}FilamentPlugin` | VERIFIED |
| Autoloading | `wikimedia/composer-merge-plugin` auto-merges `modules/*/composer.json` | VERIFIED |
| Host routes | `routes/web.php` (`/`, `/dashboard`), `routes/settings.php`, Fortify routes (`/login`, `/register`, etc.), Filament `/admin` | VERIFIED |
| Host auth | Fortify (`config/fortify.php`, `CreateNewUser.php`) registers users; `User` has ULID `public_id`, `HasRoles`, `HasApiTokens` | VERIFIED |
| Quality gates | Pint, Larastan Level 7 (`app/` + `modules/`), Pest 5 (`tests/` + `modules/*/tests/`) | VERIFIED |

---

## User Review Required

> [!IMPORTANT]
> **Anonymous History Mechanism:** Anonymous last-10 URL history uses a randomly generated token stored in an `HttpOnly`, `SameSite=Lax` cookie, with only the **SHA-256 hash** stored in `links.anonymous_token`. No raw token is persisted in the database, and no PII/IP is required to display the guest's last 10 links.

> [!WARNING]
> **Catch-all Redirect Route Safety:** `GET /{slug}` matches single-segment short links at the root of the domain. To prevent collisions with application routes (`/login`, `/register`, `/dashboard`, `/admin`, `/settings`, `/up`, `/links`, `/l/*`, `/api/*`, `/livewire/*`), we enforce two layers of defense:
> 1. The catch-all route is registered **last** via `RouteServiceProvider::booted()`.
> 2. `config/link.php` defines a reserved-slug deny list validated on both custom alias creation and random slug generation.

> [!NOTE]
> **Zero-Rewrite Forward Compatibility:** `domains` includes nullable `user_id` and `verified_at` columns (used in Phase 3 Custom Domains), and `LinkClicked` emits a typed domain event (consumed by Phase 2 `Analytics` without modifying `modules/Link`).

---

## 3. Scope

### In Scope (Phase 1)
1. **`modules/Domain`**: `domains` table, `DomainStatus` enum, `DomainData` DTO, `DomainResolver` contract + Redis-cached repository, `SystemDomainSeeder` (derived dynamically from `config('app.url')`), `DomainFilamentPlugin` + `DomainResource`.
2. **`modules/Moderation`**: `blacklist_rules` table, `BlacklistRuleType` & `CaptchaDriver` enums, `UrlSafetyChecker` contract + SSRF/scheme/blacklist implementation (cached), `CaptchaVerifier` strategy (`NullCaptchaVerifier`, `RecaptchaV3Verifier`, `TurnstileVerifier`), `ModerationFilamentPlugin` + `BlacklistRuleResource` + `ManageModerationSettings` page.
3. **`modules/Link`**: `links` table, `LinkStatus` & `RedirectType` enums, DTOs (`CreateLinkData`, `UpdateLinkData`, `LinkData`, `RedirectResolution`), `SlugGenerator` contract + `RandomBase62SlugGenerator`, `LinkRepository` contract + `CachedEloquentLinkRepository`, Actions (`CreateShortLinkAction`, `UpdateShortLinkAction`, `DeleteShortLinkAction`, `ResolveRedirectAction`), `LinkPolicy`, Events (`LinkCreated`, `LinkClicked`) + queued `IncrementLinkClickCount` listener, `RedirectController` + password unlock flow (`/l/{publicId}/unlock`), `LinkFilamentPlugin` + `LinkResource`.
4. **User & Guest UI (Livewire 4 + Flux 2)**:
   - Public homepage (`/`) with JoypurHost URL shortener hero, live shortener widget, optional Captcha integration, and Anonymous Last-10 History list.
   - Authenticated dashboard & `/links` Livewire Link Manager (create, search, filter, copy, edit, toggle status, delete) + clean sidebar navigation.
5. **Host Feature Flag Enforcement**:
   - Enforce `Feature::PrivateMode` and `Feature::Registration` on `/register` (middleware + view guards) and anonymous shortening.
6. **Tests & Living Docs**:
   - Unit, Feature, Livewire, Policy (cross-user isolation), Redirect, Moderation/SSRF/Captcha, Domain resolver, and expanded Arch boundary tests.
   - Update `docs/roadmap.md`, `docs/progress-log.md`, `docs/architecture/modules.md`, `CHANGELOG.md`, and create `docs/modules/domain.md`, `docs/modules/moderation.md`, `docs/modules/link.md`.

### Out of Scope (Deferred to Later Phases)
- Detailed click analytics tables, GeoIP, device parsing, charts (Phase 2).
- QR codes & Bio Pages (Phase 2).
- Workspaces/Teams, user-owned Custom Domains & DNS verification, Campaigns, Rotator, Splash/Overlays, Pixels, UTM builder (Phase 3).
- SaaS Billing / plan quotas (Phase 4).
- REST API v1 & Integrations (Phase 5).

---

## 4. Module Dependency Diagram

```mermaid
flowchart LR
    HOST["app/ (Host Shell)"] --> CORE["modules/Core"]
    HOST --> LINK_C["Link Contracts"]
    DOMAIN["modules/Domain"] --> CORE
    MOD["modules/Moderation"] --> CORE
    MOD -- "DomainResolver contract (loop guard)" --> DOMAIN
    LINK["modules/Link"] --> CORE
    LINK -- "DomainResolver contract" --> DOMAIN
    LINK -- "UrlSafetyChecker & CaptchaVerifier contracts" --> MOD
    LINK -. "LinkClicked event (Queue)" .-> P2["Phase 2: Analytics (Future)"]
```

- Strictly acyclic dependency graph (DAG): `Core` ← `Domain` ← `Moderation` ← `Link`.
- **Zero cross-module Eloquent model imports**, enforced by `tests/Arch/ArchitectureTest.php`.

---

## 5. Proposed Changes

### 5.1 Module: `modules/Domain`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 1 | `modules/Domain/` | Scaffold via `module:make Domain`, clean unused boilerplate | Module structure | Low |
| 2 | `modules/Domain/database/migrations/*_create_domains_table.php` | Create `domains` (`id`, `public_id` ULID, `host` unique, `scheme`, `is_system`, `is_default`, `status`, `user_id` nullable FK, `root_redirect_url`, `not_found_redirect_url`, `verified_at`, timestamps) | Dynamic relational schema (Phase 3 ready) | Low |
| 3 | `modules/Domain/app/Enums/DomainStatus.php` | Backed enum: `Active`, `PendingVerification`, `Disabled` | Zero magic strings | Low |
| 4 | `modules/Domain/app/Data/DomainData.php` | Readonly DTO with `baseUrl()` and `shortUrl(string $slug)` helpers | Cross-module contract data | Low |
| 5 | `modules/Domain/app/Contracts/DomainResolver.php` | Contract: `resolveByHost`, `resolveById`, `defaultDomain`, `activeSystemDomains`, `invalidateCache` | Decoupled domain lookups | Low |
| 6 | `modules/Domain/app/Models/Domain.php` + `CachedEloquentDomainResolver.php` | Internal model (auto-ULID, lowercase host normalization, single-default invariant) + Redis-cached resolver | Fast redirect hot path | Low |
| 7 | `modules/Domain/database/seeders/SystemDomainSeeder.php` | Idempotently seeds default system domain from `config('app.url')` | Zero hardcoded domains | Low |
| 8 | `modules/Domain/app/Filament/DomainFilamentPlugin.php` + `Resources/DomainResource.php` | Filament 5 CRUD for system domains (auto-discovered by `ModuleFilamentPluginDiscovery`) | Admin domain management | Low |

### 5.2 Module: `modules/Moderation`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 9 | `modules/Moderation/` | Scaffold via `module:make Moderation`, clean unused boilerplate | Module structure | Low |
| 10 | `modules/Moderation/database/migrations/*_create_blacklist_rules_table.php` | Create `blacklist_rules` (`id`, `public_id` ULID, `type`, `pattern`, `reason`, `is_active`, timestamps; unique `[type, pattern]`) | Dynamic blacklist storage | Low |
| 11 | `modules/Moderation/app/Enums/{BlacklistRuleType,CaptchaDriver}.php` | Backed enums (`domain/tld/keyword/regex` and `none/recaptcha_v3/turnstile`) | Type-safe rules & strategy selection | Low |
| 12 | `modules/Moderation/app/Contracts/{UrlSafetyChecker,CaptchaVerifier}.php` + `Data/UrlValidationResult.php` | Public contracts & result DTO | Clean boundary for `Link` | Low |
| 13 | `modules/Moderation/app/Services/DefaultUrlSafetyChecker.php` | Validates HTTP/HTTPS scheme, valid hostname, blocks private/reserved/loopback IPs (SSRF/open-redirect protection), prevents shortening own system domains (infinite redirect loop), matches cached blacklist rules (domain/subdomain, TLD, keyword, bounded regex) | Security & abuse defense | Med: regex safety (validate regex on save + `@preg_match` guard) |
| 14 | `modules/Moderation/app/Services/Captcha/{CaptchaManager,NullCaptchaVerifier,RecaptchaV3Verifier,TurnstileVerifier}.php` | Strategy pattern reading config/settings (`moderation.captcha_driver`, `site_key`, encrypted `secret_key`), HTTP timeout 5s, fail-closed on network error when enabled | Pluggable Captcha | Low |
| 15 | `modules/Moderation/app/Filament/{ModerationFilamentPlugin,Resources/BlacklistRuleResource,Pages/ManageModerationSettings}.php` | Filament 5 CRUD for blacklist rules + Captcha settings page | Admin control | Low |

### 5.3 Module: `modules/Link`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 16 | `modules/Link/` | Scaffold via `module:make Link`, clean unused boilerplate | Module structure | Low |
| 17 | `modules/Link/database/migrations/*_create_links_table.php` | Create `links` (`id`, `public_id` ULID, `domain_id` FK, `user_id` nullable FK, `anonymous_token` char 64 nullable, `slug`, `original_url`, `title`, `status`, `redirect_type`, `password_hash`, `expires_at`, `max_clicks`, `clicks_count`, `last_clicked_at`, timestamps, softDeletes; unique `[domain_id, slug]`) | Scalable relational core | Low |
| 18 | `modules/Link/app/Enums/{LinkStatus,RedirectType,RedirectOutcome}.php` | Backed enums | Clean state modeling | Low |
| 19 | `modules/Link/app/Data/{CreateLinkData,UpdateLinkData,LinkData,RedirectResolution}.php` | Readonly DTOs | Strict typing across boundaries | Low |
| 20 | `modules/Link/app/Contracts/{SlugGenerator,LinkRepository}.php` + Implementations | `RandomBase62SlugGenerator` (collision & reserved-slug safe) + `CachedEloquentLinkRepository` (Redis cache by `domain_id:slug`, immediate invalidation on mutation) | Fast hot path + zero duplicate slug logic | Low |
| 21 | `modules/Link/app/Actions/{CreateShortLinkAction,UpdateShortLinkAction,DeleteShortLinkAction,ResolveRedirectAction}.php` | Single-responsibility actions orchestrating feature flags, captcha (guests), URL safety, domain resolution, slug generation, password hashing, and redirect resolution | SOLID, single source of truth | Low |
| 22 | `modules/Link/app/Policies/LinkPolicy.php` | Strict owner-only view/update/delete policy (`$link->user_id === $user->id`) + admin override | Authorization & isolation | Low |
| 23 | `modules/Link/app/Events/{LinkCreated,LinkClicked}.php` + `Listeners/IncrementLinkClickCount.php` | Queued listener atomically increments `clicks_count` and updates `last_clicked_at` without blocking visitor redirects | Async extensibility for Phase 2 | Low |
| 24 | `modules/Link/app/Http/Controllers/{RedirectController,UnlockLinkController}.php` + `routes/web.php` | Catch-all `GET /{slug}` (lowest priority, regex `[A-Za-z0-9_-]+`), password unlock `GET/POST /l/{publicId}/unlock` (throttled), clean error views (404/410 expired/423 disabled) | Core redirect engine | Med: route ordering (verified via tests) |
| 25 | `modules/Link/app/Livewire/{GuestShortener,LinkManager}.php` + Flux 2 views | Livewire 4 components for homepage guest shortener + last-10 history, and authenticated `/links` full link manager | Clean interactive UI | Low |
| 26 | `modules/Link/app/Filament/{LinkFilamentPlugin,Resources/LinkResource}.php` | Filament 5 admin resource to inspect, filter, disable/enable, and delete links | Admin moderation & oversight | Low |

### 5.4 Host Shell & Cross-Cutting Updates

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 27 | `app/Http/Middleware/EnsureRegistrationEnabled.php` + `bootstrap/app.php` + `FortifyServiceProvider` | Blocks `/register` when `Feature::Registration` is disabled or `Feature::PrivateMode` is enabled | Enforces Private Service Mode & Registration toggle | Low |
| 28 | `resources/views/welcome.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/layouts/app/sidebar.blade.php` | Replace starter-kit placeholders with JoypurHost branding, `GuestShortener` on homepage, link summary & `LinkManager` navigation in sidebar (incl. `/admin` shortcut for admin roles) | Production-ready UX | Low |
| 29 | `database/seeders/DatabaseSeeder.php` | Register `DomainDatabaseSeeder` (seeds default system domain dynamically) | Zero-touch local setup | Low |
| 30 | `tests/Arch/ArchitectureTest.php` | Add dynamic cross-module model isolation rules covering `Core`, `Domain`, `Moderation`, `Link` | Guaranteed modular boundaries | Low |
| 31 | `docs/` & `CHANGELOG.md` | Create `docs/modules/{domain,moderation,link}.md`; update `docs/roadmap.md`, `docs/progress-log.md`, `docs/architecture/modules.md`, `CHANGELOG.md` | Living documentation duty | Low |

---

## 6. Design & Compatibility

- **Zero Duplicate Code:** `CreateShortLinkAction` serves both authenticated users (`LinkManager`) and anonymous guests (`GuestShortener`), and will serve Phase 5 API v1 without rewriting validation, moderation, or slug logic.
- **Strategy Pattern for Captcha:** Adding another captcha provider in the future only adds a new `CaptchaVerifier` implementation and enum case — `CreateShortLinkAction` never changes (Open-Closed Principle).
- **Backward Compatibility:** All existing Phase 0 Fortify auth tests (login, registration, password reset, 2FA, passkeys, settings) continue passing unchanged because default flags keep `Registration = true` and `PrivateMode = false`.
- **No New Composer Packages Required:** Uses Laravel 13's built-in `Illuminate\Support\Facades\Http` for Captcha verification, `Hash` for link passwords, `Cache` (Redis/Predis) for hot-path caching, and Livewire 4 + Flux 2 + Filament 5 already installed in Phase 0.

---

## 7. Security & Data Integrity

- **Authorization:** Every authenticated link mutation checks `LinkPolicy` server-side (`user_id === auth()->id()`). Cross-user update/delete/view attempts are explicitly tested and return `403`.
- **SSRF & Open-Redirect Hardening:** `DefaultUrlSafetyChecker` rejects non-HTTP(S) schemes, blocks loopback/private/link-local IP literals (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.0.0/16`, `::1`, `fc00::/7`), blocks self-domain redirect loops, and enforces active blacklist rules.
- **Password-Protected Links:** Passwords hashed with Laravel `Hash::make()` (bcrypt/argon2), verified with `Hash::check()`, unlock endpoint rate-limited (`throttle:10,1`), unlocked state stored only in the visitor's server-side session (`unlocked_links.{public_id}`).
- **Anonymous History Privacy:** Cookie stores random 64-char token (`HttpOnly`, `SameSite=Lax`); DB stores only `hash('sha256', $token)`. Max 10 most recent links returned.
- **Secrets:** Captcha secret keys persisted using `SettingsRepository::set(..., encrypt: true)` (never logged or returned in plaintext to client views).
- **Rate Limiting:** Named rate limiters `shorten-guest` (10/min per IP), `shorten-auth` (60/min per user), `link-unlock` (10/min per IP+link).

---

## 8. Database & Operations

- **Migrations:** 3 new additive migrations (`domains`, `blacklist_rules`, `links`) across `modules/{Domain,Moderation,Link}/database/migrations/`, all with clean `up()` and `down()` methods.
- **Seeding:** `SystemDomainSeeder` creates the default active system domain derived from `config('app.url')` only if none exists.
- **Rollback:** Standard `php artisan migrate:rollback` drops the 3 new tables cleanly; zero destructive changes to existing tables.
- **Production impact:** Local development only; no production actions executed.

---

## 9. Verification Plan

### Automated Tests & Quality Gates

| Check | Command | Expected Evidence | Required |
|---|---|---|---|
| Migrations & Seed | `php artisan migrate:fresh --seed` | All migrations + `SystemDomainSeeder` pass on MariaDB 12.3.2 | Yes |
| Module Discovery | `php artisan module:list` | `Core`, `Domain`, `Moderation`, `Link` all `[Enabled]` | Yes |
| Code Style | `composer lint:check` | 0 Pint violations | Yes |
| Static Analysis | `composer analyse` | Larastan Level 7 — 0 errors across `app/` and all 4 modules | Yes |
| Full Test Suite | `php artisan test` | All existing 55 tests + new Unit/Feature/Livewire/Policy/Redirect/Moderation/Domain/Arch tests pass | Yes |
| Asset Build | `npm run build` | Vite Plus build succeeds cleanly | Yes |

### New Phase 1 Test Coverage
1. **`modules/Domain/tests/Feature/DomainResolverTest.php`**: host normalization, default fallback, Redis cache hit & invalidation on update/delete, single-default invariant.
2. **`modules/Moderation/tests/Feature/UrlSafetyCheckerTest.php`**: blocks `javascript:`/`file:`, blocks private/loopback IPs, blocks self-domain loop, enforces domain/subdomain/TLD/keyword/regex blacklist rules, ignores disabled rules, cache invalidation.
3. **`modules/Moderation/tests/Feature/CaptchaVerifierTest.php`**: `none` passes, `recaptcha_v3` & `turnstile` pass/fail via `Http::fake()`, fail-closed on upstream timeout/500.
4. **`modules/Link/tests/Feature/ShortenLinkTest.php`**: authenticated create/update/delete, custom alias vs auto Base62 slug, reserved slug rejection, duplicate slug per domain rejection, cross-user `403` isolation (`LinkPolicy`), anonymous shortening + last-10 cookie history (capped at 10), Captcha enforcement for guests only.
5. **`modules/Link/tests/Feature/RedirectEngineTest.php`**: 301/302 redirect, cache hit & invalidation on update/delete, expired link (`410`), disabled link (`404`/`410`), max-clicks limit enforcement, password-protected link redirect → unlock → session access, `LinkClicked` event & `clicks_count` increment, non-collision with `/login`, `/dashboard`, `/admin`, `/up`.
6. **`tests/Feature/Auth/PrivateModeAndRegistrationTest.php`**: `/register` blocked when `Feature::Registration` is disabled or `Feature::PrivateMode` is enabled; anonymous shortening blocked in Private Mode; allowed when defaults restored.
7. **`tests/Feature/Admin/Phase1AdminResourcesTest.php`**: Filament 5 `/admin/domains`, `/admin/blacklist-rules`, `/admin/moderation-settings`, `/admin/links` accessible to `super-admin`/`admin` and `403` for regular `user`.
8. **`tests/Arch/ArchitectureTest.php`**: cross-module `Models` isolation across `Core`, `Domain`, `Moderation`, `Link`, and `App`.

### Manual / Browser Verification
- Visit `http://url-shortener.test`: shorten a URL anonymously, verify last-10 history displays, visit generated short URL and verify redirect.
- Verify `/admin/domains`, `/admin/blacklist-rules`, `/admin/moderation-settings`, and `/admin/links` render cleanly.

---

## 10. Acceptance Criteria

- [ ] `modules/Domain`, `modules/Moderation`, and `modules/Link` are enabled and pass all Pest Architecture boundary tests (zero cross-module model imports).
- [ ] Redirect engine resolves short links from Redis cache, handles 301/302, password protection, expiry, and click limits without breaking any existing host/auth/admin routes.
- [ ] URL validation blocks unsafe schemes, private/loopback IPs, self-domain loops, and active blacklist rules; Captcha strategy supports `none`, `reCAPTCHA v3`, and `Cloudflare Turnstile`.
- [ ] Anonymous shortening and last-10 history work per feature flags; Private Service Mode & Registration toggle are strictly enforced server-side.
- [ ] Authenticated users manage their own links via Livewire 4 + Flux 2 with tested cross-user authorization isolation.
- [ ] Filament 5 `/admin` automatically discovers all 4 module plugins (`Core`, `Domain`, `Moderation`, `Link`).
- [ ] `composer lint:check`, `composer analyse` (Level 7), `php artisan test`, and `npm run build` all pass with 0 errors.
- [ ] Zero hardcoded domains, secrets, entity IDs, or machine paths.
- [ ] Living documentation (`docs/modules/{domain,moderation,link}.md`, `docs/roadmap.md`, `docs/progress-log.md`, `docs/architecture/modules.md`, `CHANGELOG.md`) updated and committed cleanly with Conventional Commits.

---

## 11. Risks & Mitigations

| Risk | Mitigation |
|---|---|
| Catch-all `/{slug}` hijacking Laravel/Livewire/Filament routes | Register catch-all in `booted()` with strict single-segment regex + reserved slug config list + automated non-collision route tests |
| ReDoS from admin-entered regex blacklist patterns | Validate regex syntax on save in Filament + apply bounded `preg_match` error handling |
| Stale redirects after editing/disabling a link | Model/repository write operations synchronously flush the exact Redis cache key `link:resolve:{domain_id}:{slug}` |
| Breaking existing Fortify starter-kit registration tests | Default flags keep `Registration = true` and `PrivateMode = false`; dedicated tests verify toggling them off |

---

## 12. Approval

- **Plan status:** Approved
- **Approved scope:** Phase 1 (§3–§5)
- **Approval evidence:** User approved implementation_plan.md artifact on 2027-01-01.

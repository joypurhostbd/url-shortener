# Implementation Plan: JoypurHost URL Shortener (Modular Monolith SaaS)

> **Status:** Approved (Phase 0) · **Date:** 2027-01-01 · **Local URL:** http://url-shortener.test · **Repo root:** `D:\url-shortener`

## 1. Objective

- **User request:** Build a full-featured URL Shortener SaaS for JoypurHost on PHP 8.6 + Laravel 13 (latest) as a **modular monolith**, matching the 26-feature list provided (AI Copilot, Bio Pages, QR, SaaS billing, Teams, Custom Domains, Campaigns/Rotator, Splash/Overlay, Geo/Device targeting, UTMs, Pixels, Slack/WordPress/Zapier, Private mode, Anonymous history, Social login, Language manager, Blog, Help Center, API, URL validation + Captcha, Admin panel, Themes + template editor, Web installer, 1-Click updater, Documentation). Deliver a deep plan, start setup, and keep `docs/` continuously updated.
- **Current state:** Empty workspace (`docs/` only, no Git).
- **Desired state (this approval):** A production-grade **Phase 0 foundation** plus an approved full-product roadmap. Feature phases 1–7 each get their own detailed plan and approval gate.

### Decisions already confirmed (USER-CONFIRMED, 2027-01-01)

| Topic | Decision |
|---|---|
| UI stack | Blade + Livewire 4 + Alpine + Tailwind 4 (user panel) · **Filament 5** (admin panel) |
| Database | MySQL 8 / MariaDB (production-compatible). Local: DBngin MariaDB 12.3.2 |
| Payments | **PayPal, bKash, Bank Transfer (manual approval)**. Stripe is excluded for now (the gateway interface still allows adding it later) |
| Installer / Updater | **Full web installer + 1-click updater** (CodeCanyon-style), hardened |
| First execution scope | **Phase 0**: skeleton, modules infrastructure, auth, docs, Git, CI/test tooling |
| Distribution model | **JoypurHost internal SaaS only** (single installation; no resale license server needed; updater pulls from JoypurHost signed release channel) |
| Production hosting | **JoypurHost custom web panel** (Linux VPS / custom control panel) |

---

## 2. Repository & Environment Findings

| Item | Finding | Confidence |
|---|---|---|
| PHP | 8.6.1 NTS (Herd) with `intl, gd, bcmath, gmp, sodium, pdo_mysql, zip, uri, lexbor`. **No `redis`, `imagick`, `pcntl`** | VERIFIED |
| Composer / Node / npm | 2.11.4 / 26.11.1 / 11.20.0 | VERIFIED |
| Herd | 2.4.1 (free, no Pro services). `url-shortener.test` → `D:\url-shortener`, PHP 8.6 | VERIFIED |
| MariaDB | DBngin service `com.tinyapp.DBngin.mariadb-…` **Stopped**, 12.3.2, port 3306, datadir `D:/DB/MariaDB` | VERIFIED |
| Redis | DBngin redis **Running** on 6379 → use `predis/predis` ^3.9 (no phpredis ext) | VERIFIED |
| PostgreSQL | DBngin, running on 5432 (not used) | VERIFIED |
| Latest packages | laravel/framework 13.50.0 · livewire 4.4.14 · filament 5.12.7 · nwidart/laravel-modules 13.7.0 · laravel/ai 1.7.0 · spatie/laravel-permission 8.6.7 · sanctum 4.5.0 · socialite 5.33.0 · pest 5.5.0 · predis 3.9.0 | VERIFIED (Packagist) |
| Livewire starter kit | `dev-main` requires `laravel/framework ^13.49,!=13.50.0`, Livewire ^4.4.14, Fortify ^1.45, Flux ^2.22 | VERIFIED |
| Reference convention | `D:\crm-whatsapp-fb`: `modules/<Name>/app/...`, namespace `Modules\`, explicit PSR-4 per module, `modules_statuses.json` | VERIFIED |
| Git | Not a repository | VERIFIED |

**Assumptions (ASSUMED):** Production runs on Linux VPS (not shared cPanel) because queues, Redis, custom-domain TLS and the updater need a process supervisor and write access. See Open Questions.

---

## User Review Required

> [!IMPORTANT]
> **Local DB prerequisite:** MariaDB in DBngin is stopped. Phase 0 needs it running. Either you start it in the DBngin GUI, or I run `Start-Service` on the DBngin MariaDB service (it may need an elevated shell). I will then create the database `url_shortener` (utf8mb4_unicode_ci) and a dedicated DB user. The credentials are stored only in `.env`.

> [!WARNING]
> **PHP constraint:** I will set `"php": "^8.6"` in `composer.json` as you requested. Any production server must run PHP 8.6. If your VPS or cPanel fleet is still on 8.4/8.5, say so and I will use `^8.5`.

> [!WARNING]
> **Framework pin:** The official Livewire starter kit excludes `laravel/framework 13.50.0` (upstream pin `!=13.50.0`). Composer will resolve `13.49.x` until `13.50.1` or later is released. This is expected and not a downgrade decision on our side.

> [!CAUTION]
> **Security-sensitive features you selected:**
> - **1-Click Updater:** It downloads code and executes it on the server. My design requires **Ed25519-signed release packages**, SHA-256 verification, a pre-update file + DB backup, maintenance mode and automatic rollback. Only the super-admin can run it. It cannot be enabled unless `UPDATE_PUBLIC_KEY` is configured.
> - **Template Editor:** Editing raw Blade in the browser equals remote code execution. I propose that the editor edits only **child-theme CSS variables, custom CSS, Blade partial overrides rendered from a safe component whitelist, and header/footer HTML snippets** (sanitized). Raw PHP/Blade directives are blocked. Please confirm.

## Open Questions

> [!IMPORTANT]
> 1. **Distribution model:** Is this only JoypurHost's own SaaS (single installation), or will you also **sell/distribute** it to customers (multiple installations, which needs license keys and a release/update server)? This decides whether the updater needs a license server (Phase 7).
> 2. **Production hosting:** Linux VPS (Nginx + PHP-FPM + Supervisor + Redis) or cPanel shared? Custom domains with automatic HTTPS need a VPS reverse proxy (Caddy on-demand TLS) or Cloudflare for SaaS.
> 3. **Default short domain(s)** for production (e.g. `jph.bd`, `jphost.link`)? Not needed for Phase 0.
> 4. **Currencies:** BDT only, or BDT + USD (PayPal settles in USD)?
> 5. **Social logins:** Google, Facebook and **X (Twitter OAuth 2.0)** as listed. Any others (GitHub, LinkedIn)?
> 6. **GeoIP:** OK to use MaxMind GeoLite2 City (free, needs a MaxMind license key in `.env`)? Country + state targeting depends on it.
> 7. **Captcha:** SolveMedia is discontinued. I propose **Google reCAPTCHA v3 + Cloudflare Turnstile** (admin selects one). OK?
> 8. **Media splash:** Vine is defunct. I propose YouTube, Vimeo, Dailymotion, TikTok, Facebook Video, SoundCloud and Spotify embeds. OK?

---

## 3. Target Architecture

### 3.1 Modular monolith principles

- **One deployable Laravel app.** Domain code lives in `modules/<Name>/` (nwidart/laravel-modules v13). `app/` stays a thin **host shell**: auth (starter kit), layouts, the Filament panel provider and cross-cutting bootstrapping.
- **Boundaries:** A module exposes **Contracts (interfaces), DTOs, Events and Actions**. Other modules never touch its Eloquent models or tables directly. Pest **arch tests** enforce this rule.
- **Communication:** Synchronous calls go through contracts resolved from the container. Asynchronous calls go through domain events (`LinkCreated`, `LinkClicked`, `QrScanned`, `SubscriptionActivated`, …) on Redis queues.
- **Shared kernel (`Core` module):** settings store, feature flags (admin + per-plan), workspace context, money value object, audit log, base traits, enums.
- **Tenancy model:** **Workspace (team)-scoped single database.** `workspace_id` on every tenant-owned row, resolved **server-side** from the authenticated session/API token. A global scope + policy checks protect data, and tests cover cross-workspace access. (No `stancl/tenancy`: that package provides DB-per-tenant isolation, which a shortener does not need.)
- **Admin panel:** Filament 5 at `/admin`. Each module registers its own Filament resources through a module Filament plugin class, so admin code stays inside its module.

```mermaid
flowchart TD
    subgraph Host["app/ (host shell)"]
        AUTH["Auth (Fortify + Livewire starter kit)"]
        PANEL["Filament AdminPanelProvider"]
        LAYOUT["Layouts / Themes loader"]
    end
    subgraph Kernel["modules/Core (shared kernel)"]
        SET["Settings + Feature flags"]
        WS["Workspace context"]
        AUD["Audit log"]
    end
    subgraph Domain["Domain modules"]
        LINK[Link]
        DOM[Domain]
        ANA[Analytics]
        QR[QrCode]
        BIO[BioPage]
        CMP[Campaign]
        SPL[Splash]
        PIX[Pixel]
        TEAM[Team]
        BILL[Billing]
        AI[AiCopilot]
        INT[Integration]
        DEV[Developer API]
        MOD[Moderation]
        CMS[Cms]
        L10N[Localization]
        APP[Appearance]
        SYS[System Installer/Updater]
    end
    Host --> Kernel
    Domain --> Kernel
    LINK -- "LinkClicked event" --> ANA
    LINK -- "contract: UrlSafetyChecker" --> MOD
    LINK -- "contract: DomainResolver" --> DOM
    BILL -- "contract: PlanLimits" --> Kernel
    AI -- "contract: CreditMeter" --> BILL
    INT -- "listens: LinkCreated/LinkClicked" --> LINK
```

### 3.2 Module catalog & feature mapping

| # | Module | Responsibilities | Features covered | Phase |
|---|---|---|---|---|
| 1 | **Core** | Settings, feature flags, workspace context, audit log, money, base contracts | Admin toggles (all), Private service, Maintenance | 0 |
| 2 | **Link** | Short links, slug generation, aliases, password, expiry, click limits, redirect engine, targeting rules, rotator, params/UTM builder, anonymous history | Core shortener, Geo/Device targeting, Custom params & UTMs, Link rotator, Anonymous history | 1, 3 |
| 3 | **Domain** | System domains (admin pool), user custom domains, DNS TXT/CNAME verification, root/404 redirects per domain | Custom Domain | 1, 3 |
| 4 | **Moderation** | URL validation, blacklist (domain/TLD/keyword/regex), Google Safe Browsing (optional), abuse reports, captcha (reCAPTCHA v3 / Turnstile) for anonymous users | URL Validation & Captcha | 1 |
| 5 | **Analytics** | Click/scan ingestion via queue, bot filter, GeoIP (MaxMind), device/browser/OS (matomo/device-detector), referrers, daily rollups, charts, CSV export | Click statistics for links, QR, bio, campaigns | 2 |
| 6 | **QrCode** | QR types (URL, text, vCard, WiFi, email, SMS, phone, geo, event), colors/gradients, logo, module/eye shapes, dynamic QR via short link, scan tracking, PNG/SVG/PDF export | Advanced QR Generator | 2 |
| 7 | **BioPage** | Link-in-bio profiles, widget blocks (links, socials, text, image, video embed, contact, newsletter), themes/colors, custom slug/domain, analytics | Bio Profile | 2 |
| 8 | **Team** | Workspaces, invitations, roles (owner/admin/editor/viewer), workspace switching | Team Feature | 3 |
| 9 | **Campaign** | Link groups, public campaign page, aggregated stats, rotator links | Campaigns & Link Rotator | 3 |
| 10 | **Splash** | Custom splash pages, CTA overlays (message, contact, poll, newsletter, coupon), media auto-pages (YouTube etc.) | Splash & Overlay Pages | 3 |
| 11 | **Pixel** | 15+ providers (Meta, X, Bing/UET, Google Ads, GTM, GA4, Snapchat, Reddit, Quora, Pinterest, LinkedIn, TikTok, AdRoll, Taboola, Outbrain, Microsoft Clarity…) attached to links/bio/campaigns | Pixel Tracking | 3 |
| 12 | **Billing** | Plans, limits and feature gates, subscriptions, invoices, coupons, taxes. Gateway driver interface with **PayPal**, **bKash (tokenized)** and **Bank Transfer (manual approval)**. Dunning, webhooks (verified, idempotent) | SaaS | 4 |
| 13 | **Developer** | API keys (Sanctum tokens), REST API v1 (links, QR, bio, domains, campaigns, stats), rate limits, OpenAPI docs page | Advanced API | 5 |
| 14 | **Integration** | Slack slash command (signing-secret verified), Zapier REST hooks (subscribe/unsubscribe, LinkCreated/LinkClicked), outgoing webhooks, WordPress plugin (separate package in `integrations/wordpress/`) | Slack, WordPress, Zapier | 5 |
| 15 | **AiCopilot** | Slug suggestions, bio page generation, click-insight summaries via **laravel/ai** (OpenAI / Gemini / Anthropic). Monthly credits ledger, per-feature cost, per-user/workspace rate limits | AI Copilot | 5 |
| 16 | **Identity** (extends host auth) | Social logins (Google, Facebook, X) via Socialite, 2FA (Fortify), account/API settings | Social Logins | 5 |
| 17 | **Cms** | Blog (posts, categories, SEO), custom pages, Help Center (categories, articles, FAQ, search) | Blog, Help Center | 6 |
| 18 | **Localization** | DB-backed language manager (create/edit/delete languages, key editor, import/export JSON, auto menu), cache | Easy Translation | 6 |
| 19 | **Appearance** | 3 schemes (default/light/dark), themes + child themes, safe template editor, ad slots management | Themes, Template editor, Advertisement | 6 |
| 20 | **System** | Web installer (requirements, DB, admin, lock), 1-click updater (signed packages, backup, rollback), health checks, cron/queue status | Installer, Updater | 7 |
| — | **Docs** (not a module) | `docs/` developer + operator documentation, end-user help seeded into Help Center | Enterprise Documentation | all |

### 3.3 Redirect hot path (performance-critical)

```mermaid
sequenceDiagram
    participant V as Visitor
    participant R as RedirectController
    participant C as Redis cache
    participant E as TargetingEngine
    participant Q as Queue
    V->>R: GET https://{domain}/{slug}
    R->>C: domain by host (cached)
    R->>C: link by domain_id + slug (cached)
    alt not cached
        R->>R: DB lookup, warm cache
    end
    R->>E: evaluate (status, expiry, password, click-limit, geo/device rules, rotator)
    alt pixels / splash / overlay / media page
        R-->>V: 200 interstitial view (fires pixels, then JS/meta redirect)
    else plain redirect
        R-->>V: 301/302 (per link setting)
    end
    R->>Q: RecordClick job (after response)
    Q->>Q: bot filter, GeoIP, device parse, insert clicks, bump rollups
```

- The catch-all `/{slug}` route is registered **last**, with a reserved-word list (`admin`, `api`, `login`, `u`, `bio`, `qr`, …) stored in config.
- Target: redirect **≤ 30 ms app time** on a cache hit. Click writes never block the response.
- Cache invalidation happens on model events (update/delete) in the Link and Domain modules.

### 3.4 Core data model (high level, refined per phase)

```mermaid
erDiagram
    USERS ||--o{ WORKSPACE_USER : joins
    WORKSPACES ||--o{ WORKSPACE_USER : has
    WORKSPACES ||--o{ LINKS : owns
    WORKSPACES ||--o{ DOMAINS : owns
    DOMAINS ||--o{ LINKS : serves
    LINKS ||--o{ LINK_RULES : "geo/device rules"
    LINKS ||--o{ LINK_ROTATIONS : "rotator targets"
    LINKS ||--o{ CLICKS : records
    CLICKS }o--|| CLICK_DAILY_STATS : "rolled up"
    CAMPAIGNS ||--o{ CAMPAIGN_LINK : groups
    LINKS ||--o{ CAMPAIGN_LINK : in
    WORKSPACES ||--o{ QR_CODES : owns
    WORKSPACES ||--o{ BIO_PAGES : owns
    BIO_PAGES ||--o{ BIO_BLOCKS : contains
    WORKSPACES ||--o{ PIXELS : owns
    LINKS }o--o{ PIXELS : fires
    WORKSPACES ||--o{ SUBSCRIPTIONS : pays
    PLANS ||--o{ SUBSCRIPTIONS : defines
    SUBSCRIPTIONS ||--o{ INVOICES : bills
    INVOICES ||--o{ PAYMENTS : settles
    WORKSPACES ||--o{ AI_CREDIT_LEDGER : meters
```

- IDs: `BIGINT` auto-increment internally. **ULIDs** are exposed publicly (API, URLs) to prevent ID enumeration.
- `clicks` is append-only, indexed `(link_id, created_at)`. Monthly range partitioning is evaluated in Phase 2 against volume estimates. Dashboards read `click_daily_stats`.
- Money: `BIGINT` minor units + `currency` char(3). No floats.
- AI credits: append-only ledger (grant, consume, refund), with the balance derived from the ledger inside a transaction and a row lock.

---

## 4. Phase Roadmap (each phase gets its own detailed plan + approval)

```mermaid
flowchart LR
    P0["P0 Foundation"] --> P1["P1 Core Shortener + Domains + Moderation"]
    P1 --> P2["P2 Analytics + QR + Bio"]
    P2 --> P3["P3 Teams + Campaigns + Targeting + Splash + Pixels"]
    P3 --> P4["P4 SaaS Billing"]
    P4 --> P5["P5 API + Integrations + AI + Social login"]
    P5 --> P6["P6 CMS + Localization + Themes"]
    P6 --> P7["P7 Installer + Updater + Hardening + Docs"]
```

| Phase | Deliverable | Exit criteria |
|---|---|---|
| **P0** | Laravel 13 skeleton, modules infra, Core module (settings/flags), auth, roles, Filament admin shell, Redis, CI, docs | All checks in §9 green. Commit created |
| **P1** | Link CRUD, slug generator, redirect engine, password/expiry, system domains, anonymous shortening + last-10 history, URL validation/blacklist, captcha, private mode | Redirect tests, boundary tests, cross-user isolation tests |
| **P2** | Click ingestion + rollups + dashboards, QR generator (all types, logo, shapes, scan tracking), Bio pages builder | Analytics accuracy tests, QR render tests |
| **P3** | Workspaces/teams/invitations/roles, custom domains (DNS verify), campaigns + public page + rotator, geo/device rules, UTM/params, splash/overlay/media pages, pixels | Tenant-isolation test suite |
| **P4** | Plans/limits/feature gates, PayPal, bKash, bank transfer with admin approval, invoices, webhooks | Idempotent webhook tests, sandbox payment runs |
| **P5** | API v1 + docs, Slack, Zapier, webhooks, WordPress plugin, AI Copilot with credits, social logins | Contract tests, signature verification tests |
| **P6** | Blog, pages, help center, language manager, 3 schemes + child themes + safe editor, ads | UI/a11y checks |
| **P7** | Web installer, signed 1-click updater with rollback, load test, security review, full docs | Fresh-install E2E, update + rollback drill |

---

## 5. Phase 0 — Proposed Changes (scope of THIS approval)

### In scope
1. Local DB prerequisite (start DBngin MariaDB, create DB + user).
2. Laravel 13 project via the official **Livewire starter kit** (Livewire 4, Flux, Fortify auth: login, register, password reset, email verification, 2FA, profile settings), Pest.
3. Modules infrastructure + **Core** module (settings store + feature flags, the first real module that proves the pattern).
4. Roles & admin access (spatie/laravel-permission: `super-admin`, `admin`, `user`), Filament 5 admin panel at `/admin` (dashboard + Settings page + Users resource, read-mostly).
5. Redis (predis) for cache/queue/session. Mail = `log` locally.
6. Quality tooling: Pint, Larastan, Pest + arch tests, composer scripts, GitHub Actions CI.
7. Git init + Conventional Commits.
8. Documentation structure + `AGENTS.md` (project rules for agents).

### Out of scope
All Phase 1–7 features, production deployment, DNS/TLS, payment credentials, AI keys.

### Step table

| Step | File/module | Change | Reason | Risk |
|---|---|---|---|---|
| 1 | DBngin MariaDB | Start service. `CREATE DATABASE url_shortener` + user | DB required | Low (local only) |
| 2 | repo root | `laravel new .skeleton --livewire --pest --database=mariadb --npm --no-interaction` inside the repo, then move the contents to the root (keeping `docs/`), then remove `.skeleton` | Installer requires an empty dir | Low |
| 3 | `composer.json` | `"php": "^8.6"`, scripts `lint`, `analyse`, `test`, `check` | Standards | Low |
| 4 | deps | `nwidart/laravel-modules:^13.7`, `mhmiton/laravel-modules-livewire:^7.0`, `filament/filament:^5.12`, `spatie/laravel-permission:^8.6`, `predis/predis:^3.9`, `laravel/sanctum:^4.5` (`install:api`). Dev: `larastan/larastan`, `pestphp/pest-plugin-arch` | Foundation | Med: version resolution |
| 5 | `config/modules.php` | Publish. `modules` path → `base_path('modules')`, namespace `Modules`, custom stubs in `stubs/modules/` (Actions, Contracts, Data, Events, Filament folders) | Match `crm-whatsapp-fb` convention | Low |
| 6 | `modules/Core` | `module:make Core` + `settings` table (`group`, `key`, `value` JSON, `is_encrypted`), `SettingsRepository` contract + cached Eloquent implementation, `FeatureFlag` enum-backed checker, `settings()` helper, seeder with default flags (registration, anonymous shortening, API, private mode, …) | Admin toggles are needed by every later module | Low |
| 7 | `app/Providers/Filament/AdminPanelProvider.php` | `/admin` panel, auth guard `web`, `canAccessPanel()` → `super-admin`/`admin` role. Module plugin discovery (each module's `Filament/*Plugin.php`) | Admin shell | Low |
| 8 | `modules/Core/app/Filament` | `ManageSettings` page (general, registration, anonymous, private mode, maintenance) backed by `SettingsRepository` | Proves the admin ↔ module wiring | Low |
| 9 | `app/Models/User.php` | `HasRoles`, `FilamentUser`, `HasApiTokens`, ULID `public_id` column | Roles/API readiness | Low |
| 10 | `database/seeders` | `RolesSeeder`, `SuperAdminSeeder` reading `ADMIN_EMAIL`/`ADMIN_PASSWORD` from env (refuses to seed without them) | Zero hardcoding | Low |
| 11 | `.env.example` / `.env` | MariaDB, `REDIS_CLIENT=predis`, cache/queue/session=redis, `APP_URL=http://url-shortener.test`, `ADMIN_*`, placeholders for later modules | Config | Low |
| 12 | `tests/Arch` | Rules: modules must not use other modules' `Models`; no `dd/dump/ray`; strict types in modules; controllers don't touch `DB::` directly | Enforce boundaries | Low |
| 13 | `phpstan.neon`, `pint.json` | Larastan level 6 over `app/`, `modules/` | Static analysis | Low |
| 14 | `.github/workflows/ci.yml` | PHP 8.6 + MySQL 8 service + Redis service: composer install, pint --test, phpstan, pest, npm build | CI | Low (setup-php 8.6 availability to verify) |
| 15 | `AGENTS.md` | Project rules: module layout, boundary rules, commands, docs-update duty | Agent continuity | Low |
| 16 | `docs/` | Structure in §6 | Living documentation | Low |
| 17 | Git | `git init`, commits per logical step | Traceability | Low |

### Key code shapes (illustrative)

```php
// modules/Core/app/Contracts/SettingsRepository.php
namespace Modules\Core\Contracts;

interface SettingsRepository
{
    public function get(string $key, mixed $default = null): mixed;   // "group.key"
    public function set(string $key, mixed $value, bool $encrypt = false): void;
    public function group(string $group): array;
}
```

```php
// modules/Core/app/Enums/Feature.php
enum Feature: string
{
    case Registration = 'registration';
    case AnonymousShortening = 'anonymous_shortening';
    case AnonymousHistory = 'anonymous_history';
    case PrivateMode = 'private_mode';
    case Api = 'api';
    // later phases append cases; defaults live in modules/Core/config/config.php
}
```

```php
// tests/Arch/ModuleBoundariesTest.php (concept)
arch('modules do not reach into other modules\' models')
    ->expect('Modules\Link')
    ->not->toUse(['Modules\Analytics\Models', 'Modules\Billing\Models']);
```

### Target tree after Phase 0

```text
D:\url-shortener
├── app/                      # host shell (auth, Filament panel, layouts)
├── modules/
│   └── Core/                 # app/{Contracts,Enums,Models,Providers,Repositories,Filament}, config, database, tests
├── stubs/modules/            # customized module stubs
├── docs/                     # living documentation (see §6)
├── tests/{Feature,Unit,Arch}
├── .github/workflows/ci.yml
├── AGENTS.md
├── implementation_plan.md
└── modules_statuses.json
```

---

## 6. Documentation Strategy ("regular doc update")

| File | Purpose | Update trigger |
|---|---|---|
| `docs/README.md` | Index / navigation | New doc added |
| `docs/roadmap.md` | Phases + **feature matrix** (26 features × status: Planned / In progress / Done / Verified) | Every phase start/finish |
| `docs/progress-log.md` | Dated entries: what was done, evidence, next step | Every work session |
| `docs/architecture/overview.md` | Modular-monolith design, diagrams | Architecture change |
| `docs/architecture/modules.md` | Module catalog, contracts, events, owned tables | Module added/changed |
| `docs/architecture/decisions/ADR-XXXX-*.md` | Architecture Decision Records (ADR-0001 modular monolith, ADR-0002 workspace tenancy, ADR-0003 Filament admin, ADR-0004 MariaDB/MySQL, ADR-0005 updater security) | Each consequential decision |
| `docs/setup/local-development.md` | Herd + DBngin setup, commands | Tooling change |
| `docs/setup/deployment.md` | Production (filled in P7) | P7 |
| `docs/modules/<module>.md` | Per-module developer docs | With each module |
| `CHANGELOG.md` (root) | Keep-a-Changelog, semantic versions (drives the updater) | Every release |
| `implementation_plan.md` (root) | Current phase plan (copy of approved artifact) | Each phase |

---

## 7. Security & Data Integrity (cross-cutting)

- Server-side authorization via Policies on every resource. Workspace scope resolved from the session/token, never from request input.
- Public IDs are ULIDs. Rate limiting on shorten/redirect/API/AI/auth endpoints.
- Outbound URL fetches (metadata, Safe Browsing, media detection) use an SSRF guard (block private/reserved IP ranges, enforce timeouts).
- Webhooks (PayPal, bKash, Slack, Zapier) are signature-verified, use idempotency keys and replay windows.
- Secrets (gateway keys, AI keys) live in `.env` or encrypted settings (`is_encrypted`) and are never logged.
- Audit log for admin actions, billing changes, and updater runs.
- Open-redirect abuse is handled by the Moderation module (blacklists, Safe Browsing, abuse reporting, admin disable).

## 8. Database & Operations (Phase 0)

- **Migrations:** the starter-kit defaults (users, cache, jobs, sessions, 2FA columns) + permission tables + `settings` + `personal_access_tokens`. Run **only on the local dev DB**.
- **Rollback:** Drop the local DB and re-run `migrate:fresh --seed`. Nothing touches production.
- **Production impact:** None.

## 9. Verification Plan

### Automated

| Check | Command | Expected |
|---|---|---|
| Framework | `php artisan about` | Laravel 13.x, PHP 8.6.1, drivers mariadb/redis |
| Modules | `php artisan module:list` | `Core` enabled |
| Migrations | `php artisan migrate:fresh --seed` (local) | Exit 0, super admin seeded from env |
| Tests | `php artisan test` (Pest incl. Arch) | All pass |
| Style | `vendor/bin/pint --test` | No violations |
| Static | `vendor/bin/phpstan analyse` | 0 errors at level 6 |
| Assets | `npm run build` | Vite build succeeds |
| Routes | `php artisan route:list --except-vendor` | Auth + `/admin` routes present |

New Phase 0 tests: settings repository (get/set/encrypt/cache invalidation), feature flag defaults, admin panel access (super-admin 200, user 403), seeder refuses to run without env vars.

### Manual / runtime

- `http://url-shortener.test` → welcome page 200.
- `/register`, `/login`, `/dashboard` flow works. Dark mode toggle works.
- `/admin` → login as the seeded super admin → dashboard + Settings page save/reload.
- A browser subagent captures screenshots for the walkthrough.

## 10. Acceptance Criteria (Phase 0)

- [ ] Laravel 13 + Livewire 4 + Filament 5 app runs at http://url-shortener.test on PHP 8.6.
- [ ] `modules/Core` loads via nwidart. Settings + feature flags are persisted, cached, and editable in `/admin`.
- [ ] Only `super-admin`/`admin` roles can access `/admin` (tested).
- [ ] Redis is used for cache/queue/session. MariaDB is used locally.
- [ ] Pint, Larastan, Pest (including arch rules) are all green. The CI workflow file is present.
- [ ] No hardcoded secrets, IDs, or machine paths. The admin is seeded from env.
- [ ] `docs/` structure + ADR-0001…0005 + roadmap feature matrix + progress log are written.
- [ ] Git repo initialized with verified Conventional Commits. Working tree is clean.

## 11. Risks & Mitigations

| Risk | Mitigation |
|---|---|
| Starter-kit framework pin (`!=13.50.0`) | Accept 13.49.x. Bump when 13.50.1 ships |
| PHP 8.6 on production hosts | Confirm server PHP. Fall back to `^8.5` if needed |
| Filament 5 + Flux CSS conflicts | Separate Vite themes. Filament uses its own theme build |
| Horizon needs `pcntl` (not on Windows) | Local `queue:work`. Horizon only on Linux production (P7) |
| `setup-php` PHP 8.6 on GitHub Actions | Verify in CI. Fall back to the `shivammathur/setup-php` nightly or a container image |
| Scale of the full product (26 features) | Strict phase gates, per-phase plans, arch tests to prevent coupling |
| Updater / template editor RCE surface | Signed packages, super-admin only, whitelist-based editor (see Caution above) |

## 12. Approval

- **Plan status:** Approved
- **Approved scope:** Phase 0 (§5) + roadmap direction (§3–§4)
- **Approval evidence:** User approved explicitly on 2027-01-01 ("Approve") with confirmation of internal JoypurHost SaaS scope and custom web panel hosting.

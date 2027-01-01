# Implementation Plan: Phase 2 — Analytics, Advanced QR Generator & Bio Pages

> **Status:** Approved · **Date:** 2027-01-01 · **Phase:** 2 of 7 · **Repo root:** `D:\url-shortener`

---

## 1. Objective

- **User request:** Implement Phase 2 of the JoypurHost URL Shortener SaaS — **Click/Scan/View Analytics**, **Advanced QR Generator**, and **Bio Profile / Link in Bio Generator** — preserving strict Laravel 13 Modular Monolith boundaries, zero duplicate code, SOLID principles, dynamic relational schema, and Larastan Level 7 quality gates.
- **Current behavior (Phases 0 & 1 Verified):** `Core`, `Domain`, `Moderation`, and `Link` modules are active and verified (77/77 Pest tests, 0 PHPStan Level 7 errors, 0 Pint issues). `LinkClicked` events currently increment only a basic `clicks_count` counter with no geographic, device, referrer, or time-series analytics; no QR code or Bio Page capabilities exist.
- **Desired behavior (Phase 2):**
  1. **`modules/Analytics`:** Reusable, queued analytics engine capturing visits across **Links**, **QR Codes**, **Bio Pages** (and future Phase 3 **Campaigns** without schema rewrites). Performs bot filtering, GeoIP resolution (MaxMind GeoLite2-City with graceful offline fallback), device/OS/browser parsing (`matomo/device-detector`), daily rollups, interactive dashboards (7d/30d/90d charts + top breakdowns), and authorized CSV export.
  2. **`modules/QrCode`:** Full QR generator supporting 9 types (`url`, `text`, `email`, `sms`, `phone`, `wifi`, `vcard`, `geo`, `event`), color & shape customization, validated logo embedding, PNG/SVG download, dynamic QR mode with scan tracking (`/q/{publicId}`), Livewire 4 builder with live SVG preview, and Filament 5 admin resource.
  3. **`modules/BioPage`:** Link-in-Bio profile builder supporting custom slugs (`/@{slug}`), avatars, color/gradient themes, button styles, 8 modular widget block types (`link`, `social`, `heading`, `text`, `image`, `video`, `contact`, `divider`), block reordering, outbound click tracking (`/@{slug}/go/{blockPublicId}`), live mobile preview, SEO/OG metadata, and Filament 5 admin resource.

---

## 2. Repository & Package Findings (Verified)

| Item | Finding | Confidence |
|---|---|---|
| Git state | Branch `main`, clean (`cc55d28`, 4 commits) | VERIFIED |
| Active modules | `Core [0]`, `Domain [1]`, `Moderation [2]`, `Link [3]` | VERIFIED |
| Existing hook | `Modules\Link\Events\LinkClicked` already emits `linkId`, `linkPublicId`, `domainId`, `ipAddress`, `userAgent`, `referer`, `clickedAtIso` | VERIFIED |
| `endroid/qr-code` | Latest `6.4.2` (`php: ^8.5`), native GD SVG/PNG renderer, logo + color + round-block support | VERIFIED (Packagist) |
| `matomo/device-detector` | Latest `6.6.0` (`php: ^7.2\|^8.0`), offline bot/device/OS/browser parser | VERIFIED (Packagist) |
| `maxmind-db/reader` | Latest `v1.15.0` (`php: >=7.2`), offline `.mmdb` reader | VERIFIED (Packagist) |
| `league/csv` | Already installed (`9.31.1`) via Filament for RFC-4180 CSV export | VERIFIED |
| PHP extensions | `gd`, `mbstring`, `intl`, `zip` installed locally (no `imagick` required) | VERIFIED |

---

## User Review Required

> [!IMPORTANT]
> **New Composer Dependencies (3 justified packages):**
> 1. `endroid/qr-code` — QR rendering with custom colors, module rounding/shapes, labels, and logo embedding (native GD, no Imagick).
> 2. `matomo/device-detector` — accurate offline bot filtering and device/OS/browser parsing without third-party API calls.
> 3. `maxmind-db/reader` — offline MaxMind GeoLite2-City `.mmdb` lookups (country, state/region, city). When no `.mmdb` file is configured locally, it falls back cleanly to `Unknown` without throwing errors.

> [!NOTE]
> **Public URL Namespaces (Zero Route Collisions):**
> - Short links: `GET /{slug}` (existing catch-all, lowest priority)
> - Public Bio Profiles: `GET /@{slug}` and block click tracking `GET /@{slug}/go/{blockPublicId}`
> - Public QR Scan & Share: `GET /q/{publicId}`
> - Reserved slugs list in `modules/Link/config/config.php` will include `'q'`, `'qr-codes'`, `'bio-pages'`, and `'analytics'`.

> [!NOTE]
> **Privacy-First Visitor Uniqueness:** Raw visitor IP addresses are NOT persisted in `analytics_hits`. Instead, a daily salted SHA-256 hash (`hash_hmac('sha256', $date.'|'.$ip.'|'.$ua, config('app.key'))`) identifies unique daily visitors while keeping the database GDPR/privacy-clean.

---

## 3. Scope

### In Scope (Phase 2)
1. Install `endroid/qr-code`, `matomo/device-detector`, `maxmind-db/reader`.
2. **`modules/Analytics`**: `analytics_hits` + `analytics_daily_stats` tables, `AnalyticsSubjectType` enum, `TrackHitData` & summary DTOs, `AnalyticsRecorder` & `AnalyticsReader` contracts, `GeoIpResolver` (`MaxMindGeoIpResolver`), `UserAgentParser` (`MatomoUserAgentParser`), queued `RecordAnalyticsHitJob`, reusable Livewire `SubjectStats` component + CSV export controller, `AnalyticsFilamentPlugin` + `PlatformTrafficWidget`. Wire `LinkClicked` listener cleanly in `modules/Link` to call `AnalyticsRecorder`.
3. **`modules/QrCode`**: `qr_codes` table, `QrType` / `QrErrorCorrection` / `QrBlockShape` enums, `QrPayloadBuilder` (9 types), `EndroidQrRenderer` (SVG/PNG + colors + shapes + logo), `CreateQrCodeAction` / `UpdateQrCodeAction` / `DeleteQrCodeAction`, `QrCodePolicy`, `QrScanController` (`/q/{publicId}`), `QrDownloadController` (`/qr-codes/{publicId}/download/{format}`), Livewire `QrCodeManager` (`/qr-codes`), `QrCodeFilamentPlugin` + `QrCodeResource`.
4. **`modules/BioPage`**: `bio_pages` + `bio_blocks` tables, `BioBlockType` / `BioButtonStyle` enums, `BioThemeData` DTO, Actions (`CreateBioPageAction`, `UpdateBioPageAction`, `DeleteBioPageAction`, `SaveBioBlockAction`, `ReorderBioBlocksAction`), `BioPagePolicy`, `PublicBioController` (`/@{slug}` & `/@{slug}/go/{blockPublicId}`), Livewire `BioPageManager` (`/bio-pages`) + `BioPageEditor` (`/bio-pages/{publicId}/edit`), `BioPageFilamentPlugin` + `BioPageResource`.
5. **Host Integration & Navigation**:
   - Add `QR Codes` and `Bio Pages` to authenticated sidebar (`resources/views/layouts/app/sidebar.blade.php`), and add an `Analytics` button on each link row in `LinkManager` (`/links/{publicId}/analytics`).
   - Run `php artisan storage:link` documentation/support for uploaded QR logos and Bio avatars (strictly validated image MIME/size).
6. **Tests & Living Docs**:
   - Comprehensive tests for `Analytics`, `QrCode`, `BioPage`, cross-user `403` isolation policies, Filament admin resources, and expanded `tests/Arch/ArchitectureTest.php` covering all 7 modules!
   - Create `docs/modules/{analytics,qr-code,bio-page}.md`; update `docs/roadmap.md`, `docs/progress-log.md`, `docs/architecture/modules.md`, `docs/README.md`, and `CHANGELOG.md`.

### Out of Scope (Deferred to Phases 3–7)
- Teams/Workspaces, user Custom Domains on Bio pages (schema includes nullable `domain_id` for Phase 3), Campaigns & Rotator, Geo/Device redirect rules, Splash/Overlays, Pixels (Phase 3).
- SaaS plan limits/billing (Phase 4).
- PDF QR export & AI Bio generation (Phase 5 AI Copilot).

---

## 4. Module Dependency Graph (Strictly Acyclic DAG)

```mermaid
flowchart LR
    CORE["Core [0]"]
    ANALYTICS["Analytics [1]"] --> CORE
    DOMAIN["Domain [1]"] --> CORE
    MOD["Moderation [2]"] --> CORE
    MOD --> DOMAIN
    LINK["Link [3]"] --> CORE
    LINK --> DOMAIN
    LINK --> MOD
    LINK -- "AnalyticsRecorder contract" --> ANALYTICS
    QR["QrCode [4]"] --> CORE
    QR --> DOMAIN
    QR --> MOD
    QR -- "AnalyticsRecorder & Reader" --> ANALYTICS
    QR -- "CreateShortLinkAction (dynamic QR)" --> LINK
    BIO["BioPage [4]"] --> CORE
    BIO --> DOMAIN
    BIO --> MOD
    BIO -- "AnalyticsRecorder & Reader" --> ANALYTICS
```

- **Zero circular dependencies.**
- **Zero duplicate analytics code:** One `Analytics` module + one reusable `analytics::subject-stats` Livewire component powers Links, QR Codes, Bio Pages, and future Phase 3 Campaigns.
- **Zero cross-module Eloquent model imports**, enforced by `tests/Arch/ArchitectureTest.php`.

---

## 5. Proposed Changes

### 5.1 Dependencies & Module Scaffolding

| Step | Target | Change | Reason | Risk |
|---|---|---|---|---|
| 1 | `composer.json` | Install `endroid/qr-code`, `matomo/device-detector`, `maxmind-db/reader` | QR rendering, UA/bot parsing, GeoIP | Low |
| 2 | `modules/{Analytics,QrCode,BioPage}` | Scaffold via `module:make Analytics QrCode BioPage`, clean unused boilerplate | Modular structure | Low |

### 5.2 Module: `modules/Analytics`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 3 | `modules/Analytics/database/migrations/*_create_analytics_tables.php` | Create `analytics_hits` and `analytics_daily_stats` with composite indexes | Scalable append-only hits + fast rollups | Low |
| 4 | `modules/Analytics/app/Enums/AnalyticsSubjectType.php` | Backed enum: `Link`, `QrCode`, `BioPage`, `Campaign` | Polymorphic type safety | Low |
| 5 | `modules/Analytics/app/Data/*` | Readonly DTOs: `TrackHitData`, `GeoLocationData`, `DeviceInfoData`, `AnalyticsSummaryData`, `DailyStatPoint`, `BreakdownItem` | Clean cross-module contracts | Low |
| 6 | `modules/Analytics/app/Contracts/*` | `AnalyticsRecorder`, `AnalyticsReader`, `GeoIpResolver`, `UserAgentParser` | SOLID DIP + testability | Low |
| 7 | `modules/Analytics/app/Services/*` | `MaxMindGeoIpResolver` (graceful fallback), `MatomoUserAgentParser`, `QueuedAnalyticsRecorder`, `EloquentAnalyticsReader` | Core analytics engine | Low |
| 8 | `modules/Analytics/app/Jobs/RecordAnalyticsHitJob.php` | Queued job: parses GeoIP + UA, computes daily salted `visitor_hash`, inserts `analytics_hits`, atomically upserts `analytics_daily_stats` | Non-blocking hit ingestion | Low |
| 9 | `modules/Analytics/app/Livewire/SubjectStats.php` + Blade + CSV Export Controller | Reusable analytics dashboard (`7d`/`30d`/`90d` filter, SVG daily chart, country/device/browser/OS/referrer tables, CSV download) | Zero duplicate analytics UI | Low |
| 10 | `modules/Analytics/app/Filament/*` | `AnalyticsFilamentPlugin` + `PlatformTrafficWidget` (7-day hits KPIs on `/admin`) | Admin visibility | Low |
| 11 | `modules/Link/app/Listeners/RecordLinkAnalyticsHit.php` + `LinkAnalyticsController` | Listens to existing `LinkClicked` event and calls `AnalyticsRecorder::record()`; adds `/links/{publicId}/analytics` authorized via `LinkPolicy` | Connects Phase 1 Links cleanly | Low |

### 5.3 Module: `modules/QrCode`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 12 | `modules/QrCode/database/migrations/*_create_qr_codes_table.php` | Create `qr_codes` (`id`, `public_id` ULID, `user_id` FK, `link_id` nullable, `name`, `type`, `payload` JSON, `style` JSON, `logo_path`, `is_dynamic`, `is_public`, `scans_count`, `last_scanned_at`, timestamps, softDeletes) | Dynamic relational QR store | Low |
| 13 | `modules/QrCode/app/Enums/*` | `QrType` (9 types), `QrErrorCorrection` (`L`/`M`/`Q`/`H`), `QrBlockShape` (`square`/`rounded`/`enlarged`) | Zero magic literals | Low |
| 14 | `modules/QrCode/app/Services/QrPayloadBuilder.php` + `EndroidQrRenderer.php` | Encodes all 9 payload formats (URL, Text, Email, SMS, Phone, WiFi, vCard, Geo, Event) + renders customizable SVG/PNG with colors, shapes, labels, and optional embedded logo (GD) | Clean Strategy + Renderer | Low |
| 15 | `modules/QrCode/app/Actions/*` + `Policies/QrCodePolicy.php` | `CreateQrCodeAction` (URL safety check via `UrlSafetyChecker`, optional dynamic short link via `CreateShortLinkAction`), `UpdateQrCodeAction`, `DeleteQrCodeAction`, strict owner policy | Ownership & reuse | Low |
| 16 | `modules/QrCode/app/Http/Controllers/{QrScanController,QrDownloadController,QrAnalyticsController}.php` | Public scan/share `GET /q/{publicId}` (records analytics + increments `scans_count` + redirects URL or displays payload card), authenticated PNG/SVG export, and `/qr-codes/{publicId}/analytics` | Public scan tracking & export | Low |
| 17 | `modules/QrCode/app/Livewire/QrCodeManager.php` + Flux 2 view | Full QR code builder with live inline SVG preview, type selector, color/shape/logo controls, download buttons, and list management | Rich interactive UX | Low |
| 18 | `modules/QrCode/app/Filament/*` | `QrCodeFilamentPlugin` + `QrCodeResource` (`/admin/qr-codes`) | Admin oversight | Low |

### 5.4 Module: `modules/BioPage`

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 19 | `modules/BioPage/database/migrations/*_create_bio_pages_tables.php` | Create `bio_pages` and `bio_blocks` with `sort_order` index & foreign keys | Scalable block-based schema | Low |
| 20 | `modules/BioPage/app/Enums/*` + `Data/BioThemeData.php` | `BioBlockType` (`link`, `social`, `heading`, `text`, `image`, `video`, `contact`, `divider`), `BioButtonStyle` (`rounded`, `pill`, `square`), typed `BioThemeData` presets & custom colors | Clean design system | Low |
| 21 | `modules/BioPage/app/Actions/*` + `Policies/BioPagePolicy.php` | `CreateBioPageAction`, `UpdateBioPageAction`, `DeleteBioPageAction`, `SaveBioBlockAction` (validates URL blocks via `UrlSafetyChecker`), `ReorderBioBlocksAction`, strict owner policy | SOLID single-responsibility actions | Low |
| 22 | `modules/BioPage/app/Http/Controllers/{PublicBioController,BioAnalyticsController}.php` | Public `GET /@{slug}` (renders themed bio profile, records `AnalyticsSubjectType::BioPage` hit, increments `views_count`), `GET /@{slug}/go/{blockPublicId}` (tracks block click + safe redirect), `/bio-pages/{publicId}/analytics` | Public bio pages + click stats | Low |
| 23 | `modules/BioPage/app/Livewire/{BioPageManager,BioPageEditor}.php` + Flux 2 views | Create/list bio pages + full Bio Editor (profile, avatar upload, theme presets/colors, block CRUD, up/down ordering, live mobile phone preview) | Polished Link-in-Bio UX | Low |
| 24 | `modules/BioPage/app/Filament/*` | `BioPageFilamentPlugin` + `BioPageResource` (`/admin/bio-pages`) | Admin moderation | Low |

### 5.5 Host Shell, Arch Tests & Docs

| Step | Path | Change | Purpose | Risk |
|---|---|---|---|---|
| 25 | `modules/Link/config/config.php` | Add `q`, `qr-codes`, `bio-pages`, `analytics` to `reserved_slugs` | Route collision safety | Low |
| 26 | `resources/views/layouts/app/sidebar.blade.php` + `modules/Link/resources/views/livewire/link-manager.blade.php` | Add `QR Codes` & `Bio Pages` nav items; add `Stats` link on each link row | Unified SaaS navigation | Low |
| 27 | `tests/Arch/ArchitectureTest.php` | Expand model-isolation rules across all 7 modules (`Core`, `Domain`, `Moderation`, `Link`, `Analytics`, `QrCode`, `BioPage`) and `App` | Guaranteed boundaries | Low |
| 28 | `docs/` & `CHANGELOG.md` | Create `docs/modules/{analytics,qr-code,bio-page}.md`; update `roadmap.md`, `progress-log.md`, `modules.md`, `README.md`, `CHANGELOG.md` | Living documentation | Low |

---

## 6. Security & Data Integrity

- **Authorization:** `QrCodePolicy`, `BioPagePolicy`, and `LinkPolicy` enforce strict owner-only CRUD, CSV export, and analytics access (`403` for other users; admin role override).
- **File Uploads (QR Logo & Bio Avatar):** Validated strictly as raster images (`mimes:png,jpg,jpeg,webp`, max 512 KB for logos, max 2 MB for avatars; SVG upload disallowed to prevent stored XSS!). Stored under `storage/app/public/{qr-logos,bio-avatars}` with generated ULID filenames (never original user filenames).
- **XSS Prevention:** All Bio block text, headings, and video embed URLs are escaped or restricted to an explicit safe video-host whitelist (`youtube.com`, `youtu.be`, `vimeo.com`) when generating iframe embeds; zero raw HTML injection.
- **URL Safety:** Every QR URL payload and Bio link/social block URL passes through `Modules\Moderation\Contracts\UrlSafetyChecker` (blocks `javascript:`, SSRF/private IPs, blacklisted domains).
- **Redis Safety:** Any cached DTOs in Phase 2 follow our Phase 1 lesson: store strictly plain scalar arrays, never serialized PHP objects.

---

## 7. Database & Operations

- **Migrations:** 3 additive migrations (`analytics_hits` + `analytics_daily_stats`, `qr_codes`, `bio_pages` + `bio_blocks`), all reversible via `down()`.
- **Storage Link:** Ensure `php artisan storage:link` is created locally so uploaded avatars/logos serve cleanly.
- **Production impact:** Local dev only; no production changes executed.

---

## 8. Verification Plan

### Automated Checks

| Check | Command | Expected Evidence | Required |
|---|---|---|---|
| Dependencies | `composer install` / `composer dump-autoload` | `endroid/qr-code`, `matomo/device-detector`, `maxmind-db/reader` installed cleanly | Yes |
| Modules | `php artisan module:list` | 7 modules enabled (`Core`, `Domain`, `Moderation`, `Link`, `Analytics`, `QrCode`, `BioPage`) | Yes |
| Migrations | `php artisan migrate:fresh --seed` | All migrations + seeders pass on MariaDB 12.3.2 | Yes |
| Style | `composer lint:check` | 0 Pint violations | Yes |
| Static Analysis | `composer analyse` | Larastan **Level 7** — 0 errors across `app/` and all 7 modules | Yes |
| Test Suite | `php artisan test` | All existing 77 tests + new Phase 2 tests pass | Yes |
| Assets | `npm run build` | Vite Plus build succeeds | Yes |

### New Phase 2 Test Coverage
1. **`modules/Analytics/tests/Feature/AnalyticsEngineTest.php`**: queued hit recording from `LinkClicked`, bot filtering (`MatomoUserAgentParser`), daily rollup aggregation + unique visitor hashing, GeoIP fallback, CSV export authorization (`200` owner / `403` intruder), reusable `SubjectStats` Livewire rendering.
2. **`modules/QrCode/tests/Feature/QrCodeTest.php`**: all 9 payload builders, SVG & PNG rendering (`endroid/qr-code`), dynamic QR creation & scan tracking (`/q/{publicId}` -> redirect + `scans_count` + analytics hit), URL moderation enforcement, cross-user `403` isolation, Livewire `QrCodeManager` create/delete.
3. **`modules/BioPage/tests/Feature/BioPageTest.php`**: Bio page CRUD, slug uniqueness, block CRUD + reordering + URL moderation check, public `/@{slug}` rendering + view tracking + analytics hit, outbound `/@{slug}/go/{blockPublicId}` click tracking + redirect, unpublished page `404`, cross-user `403` isolation, Livewire `BioPageEditor`.
4. **`tests/Feature/Admin/Phase2AdminResourcesTest.php`**: `/admin/qr-codes`, `/admin/bio-pages`, and `/admin` dashboard traffic widget (`200` admin / `403` regular user).
5. **`tests/Arch/ArchitectureTest.php`**: cross-module Model boundary isolation across all 7 modules.

### Live Browser Verification
- Verify public Bio profile page (`/@{slug}`) and QR scan/share page (`/q/{publicId}`) render cleanly on `http://url-shortener.test` against real MariaDB + Redis with zero console/asset errors.

---

## 9. Acceptance Criteria

- [ ] `modules/Analytics`, `modules/QrCode`, and `modules/BioPage` are enabled, cleanly isolated, and pass all Pest Arch tests.
- [ ] Link clicks, QR scans, and Bio views ingest asynchronously into `analytics_hits` and `analytics_daily_stats` with bot filtering, UA parsing, GeoIP fallback, interactive dashboards, and authorized CSV export.
- [ ] QR Generator supports all 9 types, custom colors/shapes/logo, PNG & SVG downloads, and dynamic scan tracking.
- [ ] Bio Pages support custom `/@{slug}` profiles, themes/colors, 8 block types, reordering, live preview, and outbound click tracking.
- [ ] Filament 5 `/admin` automatically discovers all 7 module plugins.
- [ ] `composer lint:check`, `composer analyse` (Level 7), `php artisan test`, and `npm run build` all pass with 0 errors.
- [ ] Living documentation (`docs/modules/{analytics,qr-code,bio-page}.md`, `roadmap.md`, `progress-log.md`, `modules.md`, `CHANGELOG.md`) updated and committed cleanly.

---

## 10. Approval

- **Plan status:** Approved
- **Approved scope:** Phase 2 (§3–§5)
- **Approval evidence:** User approved implementation_plan.md artifact on 2027-01-01.

# Implementation Plan: Phase 6 — Blog, Custom Pages, Help Center, Easy Translation, Themes, Safe Template Editor & Ads

## 1. Objective
- **User request:** Build Phase 6 of the JoypurHost URL Shortener internal SaaS on PHP 8.6 + Laravel 13 modular monolith:
  1. **Full-Featured Blog, Custom Pages & Dedicated Help Center (`modules/Cms`):** Manage blog categories/posts (with SEO metadata and view tracking), custom legal/marketing pages, and a searchable Help Center / FAQ with helpfulness voting — all inside Filament 5 with zero third-party CMS dependencies.
  2. **Easy Translation (`modules/Localization`):** Database-backed Language Manager (create/edit/delete languages with LTR/RTL support, edit translation strings, JSON import/export) that automatically populates the live language switcher menu without redeployment.
  3. **Responsive Template with 3 Schemes (Default / Light / Dark), Child Themes, ADR-0005 Safe Template Editor & Advertisements (`modules/Appearance`):** Manage parent/child themes, color schemes, safe CSS design tokens, sanitized custom CSS & header/footer snippets (strictly zero Blade/PHP execution per ADR-0005), and configurable ad slots (auto-hidden for paid plans when enabled).
- **Current behavior:** Phases 0–5 are verified and committed (`16` enabled modules, `121/121` Pest + Arch tests passing, Larastan Level 7 with `0` errors). Currently the public homepage (`welcome.blade.php`) has no Blog, Help Center, Custom Pages, dynamic Language Switcher, Theme Token/Child-Theme system, or Ad Slot placements.
- **Desired behavior:** Add 3 clean, decoupled modules (`Localization [1]`, `Appearance [2]`, `Cms [3]` → **19 enabled modules**) integrated seamlessly into the public homepage header/footer and Filament 5 `/admin`, preserving strict modular boundaries, zero XSS/RCE vectors, and 100% backward compatibility.

---

## 2. Repository Findings
- **Application/framework versions (Verified):** PHP `8.6.1`, Laravel `13.49.0`, Livewire `4.4.14`, Flux `2.22`, Filament `5.12.7`, `nwidart/laravel-modules` `13.7.0`, Pest `5.5` + Arch `5.0`, Larastan `3.16` (Level 7), Pint `1.33`.
- **Relevant architecture (Verified):**
  - `16` active modules (`Core [0]` … `Link [99]`).
  - `resources/views/welcome.blade.php` is the public landing page where Blog, Help Center, Pricing, Language Switcher, Theme CSS tokens, Scheme Switcher, Footer Custom Pages, and Ad Slots will render conditionally via safe module Blade partials (`@includeIf(...)`) without importing any module models in `app/`.
  - `docs/architecture/decisions/ADR-0005-hardened-updater-and-template-editor.md` explicitly mandates that the Template Editor **never** executes arbitrary Blade/PHP — edits are restricted to child-theme CSS design tokens, sanitized custom CSS, and sanitized header/footer snippets.
  - `modules/Link/config/config.php` defines `reserved_slugs`; needs `'blog'`, `'help'`, `'pages'`, `'locale'`, `'theme-scheme'` added so short-link slugs cannot shadow Phase 6 public routes.
  - `bootstrap/app.php` registers web middleware; `ApplyActiveLocale` will be appended cleanly to apply the visitor's active DB-validated locale.
- **Working-tree state (Verified):** Branch `main`, clean working tree after commits `1c858eb` and `dd015ba`.

---

## 3. Scope

### In scope
1. **Core / Link / Host Incremental Updates:**
   - `modules/Core`: add `Feature::Blog`, `Feature::HelpCenter`, `Feature::Advertisements`.
   - `modules/Link/config/config.php`: reserve `'blog'`, `'help'`, `'pages'`, `'locale'`, `'theme-scheme'`.
   - `bootstrap/app.php`: append `Modules\Localization\Http\Middleware\ApplyActiveLocale` to `web` middleware stack.
   - `resources/views/welcome.blade.php`: integrate public nav links (Pricing, Blog, Help Center), dynamic Language Switcher, Light/Dark/Default scheme switcher, Theme CSS variables & sanitized header/footer snippets, Ad Slots (`home_top`, `home_bottom`), and dynamic published footer Custom Pages.
2. **`modules/Localization` (`priority: 1`):**
   - Migration `2027_01_01_100100_create_localization_tables.php` (`languages`, `translations`).
   - DTO `LanguageData` (plain-array Redis-safe), Contract `TranslationManager`, Service `CachedTranslationManager` (plain-array Redis cache + immediate invalidation), helper `t_ui(string $key, ?string $default = null)`, Middleware `ApplyActiveLocale`, Controller `LocaleSwitchController` (`GET /locale/{code}`), Seeder `LocalizationSeeder` (`en` + `bn`), Blade partial `localization::partials.switcher`.
   - Filament 5 `LocalizationFilamentPlugin`: `LanguageResource` (`/admin/languages`) & `TranslationResource` (`/admin/translations` with JSON import/export).
3. **`modules/Appearance` (`priority: 2`):**
   - Migration `2027_01_01_100200_create_appearance_tables.php` (`themes`, `ad_slots`).
   - Enums `ColorScheme` (`default`, `light`, `dark`), `AdPlacement` (`home_top`, `home_bottom`, `splash_banner`, `bio_footer`, `blog_sidebar`).
   - DTOs `ThemeData`, `AdSlotData` (plain-array Redis-safe), Contract `ThemeResolver`, Services `ThemeCssSanitizer` (blocks `</style>`, `@import`, `javascript:`, `expression(`, `<?php`, Blade tags), `SafeHtmlSanitizer` (blocks `<script>`, `on*`, `<?php`, Blade tags), `CachedThemeResolver` (resolves child-theme inheritance merging parent tokens + child overrides; hides ads for paid users via `EntitlementChecker` when `hide_for_paid_plans = true`).
   - Controller `SchemeSwitchController` (`GET /theme-scheme/{scheme}`), Seeder `AppearanceSeeder` (3 schemes + child theme + 5 ad placements), Blade partials (`appearance::partials.head-theme`, `appearance::partials.scheme-switcher`, `appearance::partials.ad-slot`).
   - Filament 5 `AppearanceFilamentPlugin`: `ThemeResource` (`/admin/themes` — Safe Template Editor + Clone Child Theme + Activate Theme) and `AdSlotResource` (`/admin/ad-slots`).
4. **`modules/Cms` (`priority: 3`):**
   - Migration `2027_01_01_100000_create_cms_tables.php` (`cms_blog_categories`, `cms_blog_posts`, `cms_pages`, `cms_help_categories`, `cms_help_articles`).
   - Enum `ContentStatus` (`draft`, `published`), Service `SafeMarkdownRenderer` (`Str::markdown` with `html_input => 'strip'`, `allow_unsafe_links => false`).
   - Public Controllers & Blade Views:
     - `BlogController`: `GET /blog`, `GET /blog/category/{slug}`, `GET /blog/{slug}`
     - `HelpCenterController`: `GET /help` (search `?q=`), `GET /help/{slug}`, `POST /help/{slug}/feedback` (rate-limited)
     - `CustomPageController`: `GET /pages/{slug}`
   - Seeder `CmsDefaultSeeder` (sample launch blog post, Terms & Privacy custom pages, Help Center category + 3 FAQ articles).
   - Filament 5 `CmsFilamentPlugin`: `BlogCategoryResource`, `BlogPostResource`, `CustomPageResource`, `HelpCategoryResource`, `HelpArticleResource`.
5. **Tests & Living Documentation:**
   - Feature tests for `Cms` (Blog, Custom Pages, Help Center search/feedback, XSS stripping, feature flags), `Localization` (CRUD languages, auto-menu rendering, locale switch, JSON import/export, cache invalidation), `Appearance` (3 schemes, child-theme token inheritance, CSS/HTML sanitizer blocking RCE/XSS, ad-slot paid-plan hiding), `Phase6AdminResourcesTest`, and expand `tests/Arch/ArchitectureTest.php` to **19 modules**.
   - Docs: `docs/modules/{cms,localization,appearance}.md`, update `docs/modules/core.md`, `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md`, `docs/progress-log.md`, `CHANGELOG.md`, `walkthrough.md`.

### Out of scope
- Phase 7 features (Web Installer, Ed25519-Signed 1-Click Updater with Backup/Rollback, Production Deployment Runbook).
- Raw PHP / Blade file editing from the web UI (explicitly prohibited by ADR-0005).

---

## 4. Proposed Changes

| Step | File/module | Proposed change | Reason | Risk |
|---|---|---|---|---|
| 1 | `modules/Core`, `modules/Link`, `bootstrap/app.php` | Add `Blog`, `HelpCenter`, `Advertisements` feature flags; reserve 5 slugs; register `ApplyActiveLocale` web middleware | Global toggles, slug collision defense, automatic locale application | Low |
| 2 | `modules/Localization` (`priority: 1`) | Scaffold module, `languages` & `translations` tables, Redis-cached `TranslationManager`, `ApplyActiveLocale`, `/locale/{code}`, `LocalizationSeeder`, Filament resources | DB-backed Easy Translation & automatic language switcher | Low |
| 3 | `modules/Appearance` (`priority: 2`) | Scaffold module, `themes` & `ad_slots` tables, `ThemeCssSanitizer` & `SafeHtmlSanitizer`, child-theme token resolver, `/theme-scheme/{scheme}`, `AppearanceSeeder`, Filament Safe Template Editor & Ad Slots | 3 color schemes, child themes, safe template editing (ADR-0005), monetization ads | Medium (sanitization must block XSS/RCE completely) |
| 4 | `modules/Cms` (`priority: 3`) | Scaffold module, 5 CMS tables, `SafeMarkdownRenderer`, `/blog`, `/help`, `/pages/{slug}` views, `CmsDefaultSeeder`, 5 Filament resources | Built-in Blog, Custom Pages, and searchable Help Center | Low |
| 5 | `resources/views/welcome.blade.php`, `database/seeders/DatabaseSeeder.php` | Wire public nav, language/scheme switchers, theme head tokens, ad slots, footer pages, and Phase 6 seeders | Unified public UX without host-to-module model coupling | Low |
| 6 | `modules/*/tests/Feature/*`, `tests/Feature/Admin/Phase6AdminResourcesTest.php`, `tests/Arch/ArchitectureTest.php` | Add Phase 6 feature/security tests and expand Arch tests to 19 modules | Independent verification of CMS, translations, themes, sanitizers, and boundaries | Low |
| 7 | `docs/*`, `CHANGELOG.md` | Document `Cms`, `Localization`, `Appearance` and update living docs | Maintain living documentation per `AGENTS.md` | Low |

---

## 5. Design and Compatibility
- **Design choice and rationale:**
  - **ADR-0005 Safe Template Editor:** Child themes store structured CSS custom properties (`tokens` JSON) + sanitized CSS + sanitized header/footer snippets — giving full visual branding control and update-safe customization with zero RCE risk.
  - **Plain-Array Redis Caching:** `CachedTranslationManager` and `CachedThemeResolver` serialize DTOs as plain arrays (`toArray()`/`fromArray()`), staying 100% compatible with Laravel 13's `allowed_classes => false` Redis unserialize hardening.
  - **Shared Public Partials (`@includeIf`):** `welcome.blade.php` stays thin and resolves contracts (`TranslationManager`, `ThemeResolver`) cleanly without touching any module Eloquent models.
- **API/interface compatibility:** Zero breaking changes to Phases 0–5 routes, APIs, tests, or modules.

---

## 6. Security and Data Integrity
- **XSS & RCE Defense:**
  - `SafeMarkdownRenderer` strips raw HTML and disallows `javascript:` / `data:` links in Blog posts, Custom Pages, and Help articles.
  - `ThemeCssSanitizer` strips `</style>`, `@import`, `expression(`, `javascript:`, `<?php`, `{{`, `{!!`, `@php` and validates hex colors.
  - `SafeHtmlSanitizer` strips `<script>`, `<iframe>`, `<object>`, `<embed>`, `<form>`, `on*=` event attributes, `javascript:` URLs, `<?php`, and Blade syntax.
- **Access Control:** All Filament CMS, Language, Translation, Theme, and Ad Slot administration routes are restricted to `super-admin` and `admin`. Public Help Center feedback votes are rate-limited (`throttle:30,1`).

---

## 7. Database and Operations
- **Migration/backfill:** 3 additive migrations (`2027_01_01_100000_create_cms_tables`, `2027_01_01_100100_create_localization_tables`, `2027_01_01_100200_create_appearance_tables`). Zero destructive schema changes.
- **Deployment order:** `composer dump-autoload`, `php artisan migrate`, seed idempotent Phase 6 seeders (`LocalizationSeeder`, `AppearanceSeeder`, `CmsDefaultSeeder`), `npm run build`, clear caches.
- **Production impact:** Local development only (`D:\url-shortener`).

---

## 8. Implementation Sequence
1. Update `Core` (`Feature` enum), `Link` (`reserved_slugs`), and scaffold `Localization`, `Appearance`, `Cms`.
2. Implement `modules/Localization` (`priority: 1`) + register `ApplyActiveLocale` in `bootstrap/app.php`.
3. Implement `modules/Appearance` (`priority: 2`) — themes, child-theme inheritance, sanitizers, scheme switcher, ad slots, Filament Safe Template Editor.
4. Implement `modules/Cms` (`priority: 3`) — Blog, Custom Pages, Help Center, safe markdown renderer, Filament resources.
5. Integrate partials into `welcome.blade.php` and seeders into `DatabaseSeeder.php`.
6. Dump autoload & verify **19 modules** via `php artisan module:list`.
7. Write Phase 6 tests + `Phase6AdminResourcesTest` + 19-module `ArchitectureTest`.
8. Run full verification suite (`migrate:fresh --seed`, Pint, Larastan Level 7, Vite build, full Pest suite) + live browser E2E on `http://url-shortener.test` (`/`, `/blog`, `/help`, `/pages/privacy-policy`, language & dark/light scheme switching).
9. Update living docs (`docs/*`, `CHANGELOG.md`, `walkthrough.md`) and create local Conventional Commits.

---

## 9. Verification Plan

| Check | Command/procedure | Expected evidence | Required? |
|---|---|---|---|
| Module discovery | `composer dump-autoload; php artisan module:list` | **19 modules enabled** (`Localization [1]`, `Appearance [2]`, `Cms [3]`, `Link [99]`) | Yes |
| Migrations & seeders | `php artisan migrate:fresh --seed --no-interaction` | 28 migrations + 8 seeders pass on MariaDB 12.3.2 | Yes |
| Code style | `vendor\bin\pint --test` | Passed (`0` violations) | Yes |
| Static analysis | `vendor\bin\phpstan analyse --memory-limit=1G` | Passed at **Level 7** (`0` errors across `app/` & 19 modules) | Yes |
| Automated tests | `php artisan test` | All 121 existing + all new Phase 6 & 19-module Arch tests pass | Yes |
| Frontend build | `npm run build` | Clean Vite Plus bundle | Yes |
| Live browser E2E | Browser subagent on `http://url-shortener.test` (`/`, `/blog`, `/help`, `/pages/privacy-policy`) | All HTTP 200, live language & theme switchers functional, 0 console/asset errors | Yes |

---

## 10. Acceptance Criteria
- [ ] All 3 new modules (`Localization`, `Appearance`, `Cms`) are enabled (`19` total) and pass 19-module `ArchitectureTest` with zero cross-module model imports.
- [ ] Blog (`/blog`, `/blog/category/{slug}`, `/blog/{slug}`), Custom Pages (`/pages/{slug}`), and searchable Help Center (`/help`, `/help/{slug}`, feedback vote) render safely with stripped XSS.
- [ ] Easy Translation DB Manager allows creating/editing/deleting languages and translations, importing/exporting JSON, and dynamically displays active languages in the public switcher menu.
- [ ] Appearance supports 3 schemes (`default`, `light`, `dark`), child-theme token inheritance, ADR-0005 safe CSS/HTML sanitization (blocks `<script>`, `</style>`, `<?php`, Blade tags), and ad slots (respecting `hide_for_paid_plans`).
- [ ] All Filament 5 Phase 6 admin resources return `200` for `super-admin` and `403` for regular users.
- [ ] Pint (`0` violations), Larastan Level 7 (`0` errors), full Pest suite (100% pass), Vite build, live browser E2E, and living docs updates all pass.

---

## 11. Risks, Blockers, and Open Questions
- None — all requirements align cleanly with ADR-0005 and the existing modular monolith architecture.

---

## 12. Approval
- **Plan status:** Approved
- **Approved scope:** Phase 6 — `modules/Localization`, `modules/Appearance`, `modules/Cms`, public landing page integration, 19-module Arch tests, and Living Documentation.
- **Approval evidence:** Explicitly approved by user (Sizar Babu) on 2027-01-01.

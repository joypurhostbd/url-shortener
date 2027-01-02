# Implementation Plan: Comprehensive Codebase Audit & Incremental Refactoring (`D:\url-shortener`)

> Mirror of the Antigravity implementation plan artifact for repository tracking.

## 1. Objective
- **User request:** Perform a full Senior Laravel Developer & Software Architect audit of `D:\url-shortener` (20-module Laravel 13 modular monolith) and design an incremental, zero-downtime, non-breaking refactoring plan to eliminate duplicate code, enforce strict modular monolith boundaries, harden security and relational integrity, apply SOLID principles, and make the codebase production-ready.
- **Current behavior (verified baseline):**
  - Quality gates are green: **Laravel Pint** passes (`0` issues), **Larastan Level 7** passes (`0` errors), **Pest** passes (`142` tests, `1,738` assertions).
  - Underneath the passing tests, the audit uncovered **11 Critical**, **14 High**, **18 Medium**, and **8 Low** architectural, security, relational-database, performance, and DRY defects across the 20 modules.
- **Desired behavior:**
  - Zero critical/high security vulnerabilities (IDOR, SSRF, XSS, webhook/payment integrity, unenforced Sanctum token scopes).
  - Fast, cache-warm redirect hot path (0 synchronous uncached DB queries on cache hit) and race-free analytics/billing writes.
  - Strict Modular Monolith boundaries enforced by Pest Arch tests (zero cross-module concrete imports).
  - Zero duplicated boilerplate (shared traits, base classes, contracts) and clean, decomposed Livewire/Filament/Service classes following SOLID.
  - Dynamic, configurable, zero-hardcoding code with locked dependency constraints and full backward compatibility.

## 2. Repository Findings (Verified Evidence)
- **Stack & versions:** PHP `^8.6`, Laravel `13.49`, Livewire `4.4.14`, Flux `2.22`, Filament `5` (`*` in `composer.json`), `nwidart/laravel-modules` (`*`), Pest `5.5`, Larastan `3.16` (Level 7).
- **Scale:** 20 enabled modules (`modules_statuses.json`), 497 PHP files under `modules/*/app/`, 40 Eloquent models, 30 migrations (8 root + 22 module), 20 Filament plugins, 60 ServiceProviders, 15 Livewire components, 10 Policies.
- **Working-tree state:** Branch `main`, clean working tree at commit `07904cf`.

### Critical Findings (11)
1. **Outbound Webhook SSRF + Response Exfiltration** (`DefaultUrlSafetyChecker.php:70-92`, `DeliverWebhookJob.php:42,67-86`) — no DNS resolution, redirects followed, raw response stored & shown to user.
2. **Cross-Tenant Analytics Livewire IDOR** (`SubjectStats.php:14-16,49-53`) — `$subjectType`/`$subjectId` unlocked, zero authorization.
3. **Slack Workspace Takeover IDOR** (`IntegrationManager.php:62-79`) — `updateOrCreate` on `slack_team_id` overwrites victim's `user_id`.
4. **Cross-Tenant Link Theft IDOR** (`AttachLinkToCampaignAction.php:19-34`) — never verifies `$linkId` ownership.
5. **Cross-User AI Click Insights IDOR** (`GenerateClickInsightsAction.php:33-36`) — `null !== null` bug when `$workspaceId` is `null`.
6. **11× Duplicate Email Verification Listeners** — 10 `EventServiceProvider`s omit `configureEmailVerification()` override.
7. **Wildcard `*` Dependencies in `composer.json`** — 6 core packages (`filament`, `sanctum`, `laravel-modules`, `laravel-modules-livewire`, `predis`, `spatie/laravel-permission`).
8. **Analytics Daily Stats Lost-Update Race** (`RecordAnalyticsHitJob.php:67-87`) — non-atomic `firstOrCreate` + PHP addition.
9. **Redirect Hot-Path SQL Storm** (`RedirectController.php`, `RecordLinkAnalyticsHit.php`, `DispatchLinkClickedWebhooks.php`) — 6–7 uncached SQL queries synchronously on cache-warm redirects.
10. **Financial Audit Cascade Delete** (`2027_01_01_080000_create_billing_tables.php:39,60,83,84`) — `cascadeOnDelete()` on `users` wipes `invoices`, `payment_transactions`, `subscriptions`.
11. **2× N+1 Query Bomb in `CachedEloquentLinkRepository`** (`Link.php:150-196`, `CachedEloquentLinkRepository.php:60-95,114-125`) — `Link::toData()` triggers per-row `link_pixels` + `targetingRules` queries.

## 3. Phased Execution Plan (5 Incremental Non-Breaking Phases)
1. **Phase 1 — Critical Security, IDOR, SSRF, Billing Integrity & Email Bug:** Fix all 5 Critical security issues, 11× email verification bug, Sanctum ability enforcement, payment callback/webhook races, `SafeHtmlSanitizer` XSS, splash/pixel ownership, IPv6 SSRF, and external ULID leak.
2. **Phase 2 — Hot-Path Performance, Concurrency & Database Relational Integrity:** Eliminate redirect SQL storm, fix `RecordAnalyticsHitJob` race, fix `Link::toData()` N+1, move `Schema::hasTable()` inside cache, stream analytics CSV, cache `PlanEntitlementChecker`, fix `InvoiceNumberGenerator` race, add missing FKs & 11 composite indexes, switch Billing FKs to `restrictOnDelete()`.
3. **Phase 3 — Modular Monolith Boundaries, Dependency Locking & Arch Gate:** Eliminate all 16 cross-module concrete imports via Contracts/Aliases/Events, lock 6 wildcard `*` `composer.json` constraints, clean dead scaffold API routes/seeders/providers, add `strict_types` to 21 providers, harden `tests/Arch/ArchitectureTest.php`.
4. **Phase 4 — Zero-Duplication (DRY) Shared Core Primitives:** Extract `HasPublicId` (24 models), `ResolvesAuthenticatedUser` (13 Livewire components), `AbstractSettingsPage` (6 Filament pages), `AbstractWorkspacePolicy`, `FilesystemCleaner`, `MoneyData::fromMajorDecimalString()`, shared OAuth token cache, unified ServiceProviders, and remove hardcoded URLs/magic numbers.
5. **Phase 5 — SOLID Decomposition, Workspace Isolation, Rate Limiting & Docs:** Decompose `LinkManager`, `GitDeploymentsPage`, `BioPageEditor`, `QrCodeManager`; enforce strict workspace scoping & pagination on 8 unbounded lists; add rate limiting on public QR/redirect/bio/campaign endpoints; update `docs/progress-log.md`, `docs/roadmap.md`, `CHANGELOG.md`.

## 4. Verification Plan
- `composer lint:check` (Pint)
- `composer analyse` (Larastan Level 7)
- `php artisan test` (Pest 142+ existing + new security/perf/arch tests)
- `npm run build` (when views change)

## 5. Open Decisions Required
1. Execute all 5 phases sequentially (with verification after each) or Phase 1–2 first?
2. `SafeHtmlSanitizer`: PHP 8.6 native `Dom\HTMLDocument` allowlist sanitizer (recommended, zero new deps) vs. `symfony/html-sanitizer`?
3. Confirm changing Billing `users` foreign keys from `cascadeOnDelete()` to `restrictOnDelete()`.

## 6. Approval
- **Plan status:** Approved & Implemented (Phases 1–5)
- **Approved scope:** All 5 phases + EGM independent verification + Browser verification
- **Approval evidence:** User explicitly approved on 2027-01-02

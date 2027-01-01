# Implementation Plan: Phase 7 — Hardened Web Installer, Ed25519-Signed 1-Click Updater, System Health & Production Runbook

> **EGM Audit Note:** The external EGM subagents (`egm-design`, `egm-implementation-readiness`, `egm-codebase-details`, `egm-zoom-out`) returned `RESOURCE_EXHAUSTED (429)` on quota, so all 4 EGM review lenses were applied directly against the live codebase and ADR-0005. Every Critical/High design & readiness finding (anti-downgrade version checks, canonical Ed25519 signing payload, redirect-disabled SSRF defense, Zip-Bomb limits, installer concurrency & symlink protection, isolated `$targetRoot` testability, and honest file+DB rollback semantics) has been built directly into this plan.

## 1. Objective
- **User request:** Complete **Phase 7 (Final Phase)** of the JoypurHost URL Shortener internal SaaS on PHP 8.6 + Laravel 13 modular monolith:
  1. **Hardened Quick & Easy Web Installer (`modules/System`):** Step-by-step web wizard (`/install`) verifying PHP/extensions/permissions, testing DB & Redis connectivity, safely writing `.env`, running migrations & idempotent seeders, creating the `super-admin` account dynamically, and permanently locking itself (`storage/app/installed.lock` + DB super-admin check → `404` thereafter).
  2. **Ed25519-Signed 1-Click Updater (`modules/System`, ADR-0005):** Pulls releases exclusively from JoypurHost's internal release channel, enforces strict version upgrade (`>`), disables HTTP redirects + checks pinned `UPDATE_ALLOWED_HOSTS` + `UrlSafetyChecker`, verifies SHA-256 + detached Ed25519 signature (`ext-sodium`), blocks Zip-Slip/symlinks/Zip-Bombs/protected-path overwrites, creates a pre-update backup ZIP, overlays staged files under a concurrency lock, runs migrations, and automatically restores the pre-update backup on failure.
  3. **System Health & Security Audit (`/admin/system-health` + `docs/setup/security-audit.md`) & Complete Production Deployment Guide (`docs/setup/deployment.md`)** for JoypurHost's Custom Web Panel (Nginx + Caddy on-demand TLS for user custom domains, PHP 8.6-FPM, MariaDB 11+, Redis 7+, Supervisor, Cron, Ed25519 release signing workflow, backup & verified restore drill).
- **Current behavior:** Phases 0–6 are verified and committed (`19` enabled modules, `129/129` Pest + Arch tests passing, Larastan Level 7 with `0` errors). `modules/System` (20th module) does not exist yet and `docs/setup/deployment.md` is a Phase 0 outline.
- **Desired behavior:** `modules/System` (`priority: 1`) completes all **20 planned modules** and all **26 requested features** with zero RCE/Zip-Slip/re-install vulnerabilities, full 20-module Arch boundary tests, and production-ready operations docs.

---

## 2. Repository Findings
- **Runtime extensions (Verified):** PHP `8.6.1`, `ext-sodium=yes`, `ext-zip=yes`, `ext-pdo_mysql=yes`.
- **Existing architecture (Verified):**
  - `19` active modules (`Core [0]` … `Link [99]`).
  - `App\Filament\Support\ModuleFilamentPluginDiscovery` auto-discovers `Modules\System\Filament\SystemFilamentPlugin`.
  - `App\Enums\RoleName::SuperAdmin` (`super-admin`) vs `RoleName::Admin` (`admin`) lets us restrict `SystemUpdaterPage` exclusively to `super-admin` via `canAccess(): bool` while letting both `super-admin` and `admin` view `SystemHealthPage`.
  - `Modules\Moderation\Contracts\UrlSafetyChecker` is already available for SSRF validation on release URLs (zero duplicate SSRF code).
  - `modules/Link/config/config.php` needs `'install'` added to `reserved_slugs`.
  - `.env.example` already has `# UPDATE_PUBLIC_KEY=`; we will add `# UPDATE_CHANNEL_URL=` and `# UPDATE_ALLOWED_HOSTS=`.
- **Working-tree state (Verified):** Branch `main`, clean working tree after commits `cc91da9` and `2a8a326`.

---

## 3. Scope

### In scope
1. **`modules/System` (`priority: 1`, 20th module):**
   - Migration `2027_01_01_110000_create_system_update_logs_table.php` (`system_update_logs`).
   - Enum `UpdateStatus` (`checking`, `backing_up`, `applying`, `completed`, `rolled_back`, `failed`).
   - DTOs `ReleaseManifestData`, `RequirementCheckData`, `HealthCheckData`.
   - Contracts `ReleaseVerifier`, `ArchiveExtractor`, `EnvironmentWriter`.
   - Services:
     - `InstallerState`: checks `storage/app/installed.lock` AND whether any `super-admin` user exists in DB; writes lockfile atomically (`LOCK_EX`).
     - `SystemRequirementsChecker`: PHP >= 8.6, extensions (`pdo_mysql`, `mbstring`, `openssl`, `gd`, `sodium`, `zip`, `intl`), writable `storage/` & `bootstrap/cache/`, live DB & Redis probes.
     - `SafeEnvWriter`: validates key regex `^[A-Z0-9_]+$`, strips `\r`, `\n`, `\0`, rejects symlinked `.env`, escapes/quotes values, creates `.env.bak`, writes atomically via temp file + `rename()`.
     - `Ed25519ReleaseVerifier`:
       - Canonical signed payload: `"jph-release-v1\n{$version}\n{$sha256Lower}\n{$minPhp}"` verified with `sodium_crypto_sign_verify_detached($sigBytes, $canonical, $pubKeyBytes)` (fail-closed if `UPDATE_PUBLIC_KEY` unset or invalid).
       - Enforces `version_compare($manifest->version, $currentVersion, '>')` (anti-downgrade / anti-replay), `version_compare(PHP_VERSION, $manifest->minPhp, '>=')`, `https://`, pinned `UPDATE_ALLOWED_HOSTS`, `UrlSafetyChecker`, and `Http::withoutRedirecting()` (blocks redirect-based SSRF).
     - `SafeZipArchiveExtractor`: enforces max archive size (`50MB`), max entry count (`5,000`), max uncompressed size (`200MB`); rejects `..`, absolute paths, null bytes, ZIP symlinks (`(externalAttributes >> 16) & 0170000 === 0120000`), and protected paths (`.env`, `.git`, `storage/`, `bootstrap/cache/`).
     - `SystemBackupService`: creates pre-update ZIP snapshot of target files inside `storage/app/system-backups/` and restores cleanly on rollback; accepts injectable `$targetRoot` (default `base_path()`) for safe isolated testing.
     - `SystemHealthAuditor`: checks PHP version, extensions, DB & Redis latency, `APP_DEBUG`, `installed.lock`, `UPDATE_PUBLIC_KEY`, storage writability, and 20-module inventory.
   - Actions:
     - `RunWebInstallAction`: acquires `Cache::lock('system:install:lock', 120)`, validates admin password (`>=12` chars), optionally updates `.env`, runs `migrate --force`, seeds default seeders (`Roles`, `Core`, `Domain`, `Billing`, `Localization`, `Appearance`, `Cms`), creates `super-admin`, writes `installed.lock`.
     - `CheckForUpdatesAction`: fetches & validates signed manifest (`Http::withoutRedirecting()`) against `UPDATE_CHANNEL_URL`.
     - `ApplySignedUpdateAction`: enforces `RoleName::SuperAdmin` (`AuthorizationException` for `admin` & `user`), acquires `Cache::lock('system:update:lock', 600)`, downloads archive (`withoutRedirecting`), verifies SHA-256 + Ed25519 signature, creates pre-update backup ZIP, extracts to staging dir, overlays `$targetRoot`, runs `migrate --force` (unless skipped in isolated dry-root tests), clears caches; on ANY failure, automatically restores pre-update backup ZIP and marks log `UpdateStatus::RolledBack` with error details.
   - Middleware `EnsureNotInstalled` → returns `404` on `/install*` once installed.
   - Web Installer UI: `GET /install`, `POST /install/test-connection`, `POST /install/complete` (`SystemController` + responsive Blade wizard).
   - CLI Artisan Commands:
     - `php artisan system:sign-release <zipPath> --version=X.Y.Z --download-url=https://... --private-key-file=... [--min-php=8.6.0]`
     - `php artisan system:install-lock`
   - Filament 5 `SystemFilamentPlugin`:
     - `SystemHealthPage` (`/admin/system-health` — `super-admin` & `admin`).
     - `SystemUpdaterPage` (`/admin/system-updater` — `super-admin` ONLY via `canAccess()`).
2. **Incremental Host / Link / Env Updates:**
   - `modules/Link/config/config.php`: reserve `'install'`.
   - `.env.example`: document `UPDATE_CHANNEL_URL`, `UPDATE_ALLOWED_HOSTS`, `UPDATE_PUBLIC_KEY`.
   - `modules_statuses.json`: enable `System`.
3. **Tests & Living Documentation:**
   - `modules/System/tests/Feature/WebInstallerTest.php` (`SafeEnvWriter` newline-injection & symlink rejection, requirements check, fresh install flow + permanent `404` lockout).
   - `modules/System/tests/Feature/SignedUpdaterTest.php` (real `sodium_crypto_sign_keypair()` signing, valid signed update succeeds on isolated temp root, tampered ZIP rejected, wrong signature rejected, downgrade version rejected, missing `UPDATE_PUBLIC_KEY` fail-closed, Zip-Slip `../evil.php` rejected, non-super-admin `403`, simulated failure triggers automatic backup restoration + `rolled_back` status).
   - `tests/Feature/Admin/Phase7AdminResourcesTest.php` (`/admin/system-health` 200 for super-admin & admin, 403 for user; `/admin/system-updater` 200 for super-admin, 403 for admin & user!).
   - Expand `tests/Arch/ArchitectureTest.php` to all **20 modules**.
   - Complete **`docs/setup/deployment.md`** (JoypurHost Custom Web Panel Nginx + Caddy on-demand TLS, PHP 8.6-FPM, MariaDB, Redis, Supervisor, Cron, Ed25519 release signing, backup/restore drill, rollback runbook).
   - Create **`docs/setup/security-audit.md`** & **`docs/modules/system.md`**; update `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md` (all 8 phases & all 26 features `Verified`!), `docs/progress-log.md`, `CHANGELOG.md`, `walkthrough.md`.

### Out of scope
- Running live deployments or remote Git pushes without separate authorization.
- Third-party resale license server (excluded per ADR-0005).

---

## 4. Proposed Changes

| Step | File/module | Proposed change | Reason | Risk |
|---|---|---|---|---|
| 1 | `modules/Link/config/config.php`, `.env.example` | Reserve `'install'` slug; document `UPDATE_*` env vars | Prevent slug shadowing & document updater config | Low |
| 2 | `modules/System/` (scaffold, migration, enums, DTOs, contracts, model) | Create `system_update_logs`, `UpdateStatus`, DTOs, contracts | Clean 20th module foundation | Low |
| 3 | `modules/System/` (Installer: `InstallerState`, `SystemRequirementsChecker`, `SafeEnvWriter`, `RunWebInstallAction`, `EnsureNotInstalled`, `/install` wizard) | Hardened web installer with atomic `.env` writer & permanent lockout | Zero-manual-SQL deployment without re-install exposure | High (atomic lock & env escaping) |
| 4 | `modules/System/` (Updater: `Ed25519ReleaseVerifier`, `SafeZipArchiveExtractor`, `SystemBackupService`, `ApplySignedUpdateAction`, `CheckForUpdatesAction`, CLI signer) | ADR-0005 Ed25519 signed updater with anti-downgrade, Zip-Slip/Bomb guards, backup & rollback | Secure internal 1-click updates | High (crypto & archive extraction) |
| 5 | `modules/System/` (Filament `SystemFilamentPlugin`, `SystemHealthPage`, `SystemUpdaterPage`, `SystemHealthAuditor`) | Admin health audit & super-admin-only updater panel | Operational control & visibility | Medium (strict super-admin gate) |
| 6 | `modules/System/tests/Feature/*`, `tests/Feature/Admin/Phase7AdminResourcesTest.php`, `tests/Arch/ArchitectureTest.php` | Comprehensive installer, Ed25519 crypto, Zip-Slip, rollback, RBAC & 20-module Arch tests | Independent proof of security & recovery | Low |
| 7 | `docs/setup/{deployment,security-audit}.md`, `docs/modules/system.md`, `docs/{README,architecture/modules,roadmap,progress-log}.md`, `CHANGELOG.md` | Full JoypurHost production runbook, security audit & final 26-feature docs | Enterprise-level living documentation | Low |

---

## 5. Design and Compatibility
- **Canonical Ed25519 Signature Binding:** Signing `"jph-release-v1\n{$version}\n{$sha256Lower}\n{$minPhp}"` binds archive contents, semantic version, and minimum PHP version cryptographically in a single 64-byte detached Ed25519 signature.
- **Zero-Mutation Testability:** `ApplySignedUpdateAction` and `SystemBackupService` accept an optional `$targetRoot` (defaulting to `base_path()`), allowing full end-to-end extraction, backup, overlay, and automatic rollback tests inside `sys_get_temp_dir()` without touching repository files.
- **Honest File vs DB Rollback:** File rollback from pre-update backup ZIP is deterministic and automatic; production database rollback for destructive/data-mutating migrations relies on the mandatory pre-update MariaDB snapshot documented in `docs/setup/deployment.md`.

---

## 6. Security and Data Integrity
- **Fail-Closed Updater:** Disabled unless `UPDATE_PUBLIC_KEY` (valid 32-byte Ed25519 key) and `UPDATE_CHANNEL_URL` (`https://`) are configured.
- **SSRF & Redirect Defense:** Both manifest fetch and ZIP download use `Http::withoutRedirecting()`, `https://` enforcement, `UPDATE_ALLOWED_HOSTS` allowlist, and `Moderation\Contracts\UrlSafetyChecker`.
- **RBAC:** `SystemUpdaterPage` and `ApplySignedUpdateAction` require `RoleName::SuperAdmin` exclusively (`admin` and `user` receive `403`).
- **Installer Lockout:** Dual check (`storage/app/installed.lock` OR existing `super-admin` user) guarantees `/install` returns `404` on any provisioned instance.

---

## 7. Verification Plan

| Check | Command/procedure | Expected evidence | Required? |
|---|---|---|---|
| Module discovery | `composer dump-autoload; php artisan module:list` | **20 modules enabled** (`System [1]` … `Link [99]`) | Yes |
| Migrations & seeders | `php artisan migrate:fresh --seed --no-interaction` | 29 migrations + 8 seeders pass on MariaDB 12.3.2 | Yes |
| Code style | `vendor\bin\pint --test` | Passed (`0` violations) | Yes |
| Static analysis | `vendor\bin\phpstan analyse --memory-limit=1G` | Passed at **Level 7** (`0` errors across `app/` & 20 modules) | Yes |
| Automated tests | `php artisan test` | All 129 existing + all new Phase 7 & 20-module Arch tests pass | Yes |
| Frontend build | `npm run build` | Clean Vite Plus bundle | Yes |
| Live browser E2E | Browser subagent on `http://url-shortener.test` (`/install` returns `404` locked, `/up` `200`, `/` `200`) | Locked installer `404`, healthy app `200`, 0 console errors | Yes |

---

## 8. Acceptance Criteria
- [ ] All **20 modules** are enabled (`modules/System [1]` included) and pass 20-module `ArchitectureTest` with zero cross-module model imports.
- [ ] Web Installer `/install` checks requirements, prevents `.env` newline injection & symlinks, runs migrations/seeders/super-admin creation, and permanently locks `/install` (`404`) via `installed.lock` + DB super-admin check.
- [ ] 1-Click Updater verifies Ed25519 signature over canonical release payload + SHA-256 + anti-downgrade version + no-redirect SSRF guard, blocks Zip-Slip/symlinks/Zip-Bombs/protected files, restricts execution to `super-admin` only, and automatically rolls back from backup ZIP on failure.
- [ ] `php artisan system:sign-release` and `php artisan system:install-lock` execute cleanly.
- [ ] Filament `/admin/system-health` (`super-admin` & `admin` = `200`, `user` = `403`) and `/admin/system-updater` (`super-admin` = `200`, `admin` & `user` = `403`) enforce exact RBAC.
- [ ] Complete `docs/setup/deployment.md`, `docs/setup/security-audit.md`, `docs/modules/system.md`, and updated `docs/roadmap.md` (all 8 phases & 26 features `Verified`) are committed.
- [ ] Pint (`0` violations), Larastan Level 7 (`0` errors), full Pest suite (100% pass), Vite build, and live browser E2E all pass.

---

## 9. Approval
- **Plan status:** Approved
- **Approved scope:** Phase 7 — `modules/System` (Web Installer, Ed25519-Signed 1-Click Updater, System Health), 20-module Arch tests, Security Audit & Complete Production Deployment Guide.
- **Approval evidence:** Explicitly approved by user (Sizar Babu) on 2027-01-01 with EGM plugin audit requested.

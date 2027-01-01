# Changelog

All notable changes to the **JoypurHost URL Shortener** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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

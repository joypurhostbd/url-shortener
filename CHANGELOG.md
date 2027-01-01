# Changelog

All notable changes to the **JoypurHost URL Shortener** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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

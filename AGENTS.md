# JoypurHost URL Shortener — Agent & Developer Operating Rules

> **Scope:** Applies to `D:\url-shortener` (JoypurHost internal URL Shortener SaaS).

## 1. Stack & Runtime Baseline

- **PHP:** `^8.6` (strict types required in all `modules/` classes)
- **Framework:** Laravel 13 (official Livewire starter kit: Livewire 4, Flux 2, Fortify 1.45)
- **Admin Panel:** Filament 5 (`/admin`, role-gated to `super-admin` and `admin`)
- **Modular Monolith:** `nwidart/laravel-modules` v13 (`modules/<Name>/`, PSR-4 `Modules\<Name>\`) + `wikimedia/composer-merge-plugin`
- **Database:** MariaDB / MySQL 8 (local: DBngin MariaDB 12.3.2; tests: SQLite in-memory by default, MariaDB in CI)
- **Cache / Queue / Session:** Redis via `predis/predis`
- **Quality Gates:** Laravel Pint (`composer lint:check`), Larastan level 7 (`composer analyse`), Pest 5 + Arch tests (`php artisan test`), Vite build (`npm run build`)

## 2. Modular Monolith Rules (Non-Negotiable)

1. **`app/` is a thin host shell.** Put domain logic inside `modules/<Name>/`, never in `app/`.
2. **Strict module boundaries:**
   - Modules communicate synchronously ONLY via `Contracts` (interfaces) and `Data` (DTOs), and asynchronously via `Events`.
   - **Never** import another module's Eloquent `Models` directly (`tests/Arch/ArchitectureTest.php` enforces this).
   - Host `app/` must not import module Eloquent models directly either — resolve module contracts from the container.
3. **Filament integration (Open-Closed Principle):**
   - Each module that exposes admin UI MUST provide `Modules\{Name}\Filament\{Name}FilamentPlugin` implementing `Filament\Contracts\Plugin`.
   - `App\Filament\Support\ModuleFilamentPluginDiscovery` automatically registers plugins from all enabled modules. Do not hardcode module resources inside `AdminPanelProvider`.
4. **Module anatomy:**
   - `modules/<Name>/app/{Actions,Contracts,Data,Enums,Events,Filament,Http,Models,Policies,Providers,Repositories,Services}`
   - `modules/<Name>/config/config.php` (registered automatically for Larastan `configDirectories`)
   - `modules/<Name>/database/{factories,migrations,seeders}`
   - `modules/<Name>/tests/{Feature,Unit}`
5. **Zero duplication & zero hardcoding:**
   - Never hardcode secrets, credentials, entity IDs, URLs, or machine paths.
   - Use backed PHP enums for roles, feature flags, and domain states.
   - Seeders that create privileged accounts MUST read credentials from `config()` / `.env` and fail loudly if missing.
6. **Public identifiers:** Expose ULIDs (`public_id`) externally; keep auto-increment `BIGINT` for internal foreign keys.

## 3. Standard Commands

```bash
composer lint             # Auto-format code with Laravel Pint
composer lint:check       # Check formatting (CI gate)
composer analyse          # Run Larastan static analysis (level 7)
php artisan test          # Run Pest Unit, Feature, Module, and Arch tests
composer check            # Run config:clear + lint:check + analyse + test
npm run build             # Build frontend assets with Vite Plus
php artisan module:list   # Verify enabled modules
php artisan migrate:fresh --seed  # Local dev reset only (never production)
```

## 4. Living Documentation Duty

Every completed task or phase MUST update:
- `docs/progress-log.md` — add a dated entry with scope, evidence, and next step.
- `docs/roadmap.md` — update feature statuses (`Planned` → `In Progress` → `Done` → `Verified`).
- `docs/modules/<module>.md` — create or update when adding/changing a module's contracts, tables, or behavior.
- `docs/architecture/decisions/ADR-XXXX-*.md` — record consequential architecture choices.
- `CHANGELOG.md` — record user-facing or operational changes under `[Unreleased]`.

## 5. Deployment Context

- Internal JoypurHost SaaS (single installation, no resale license server).
- Hosted on JoypurHost's custom web panel (Linux VPS with Nginx/Apache/Caddy, PHP-FPM 8.6, MariaDB/MySQL, Redis, Supervisor).

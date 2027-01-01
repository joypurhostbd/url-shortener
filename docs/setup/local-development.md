# Local Development Setup

## Prerequisites

- **PHP 8.6+** (via Laravel Herd 2.4+) with extensions: `pdo_mysql`, `mbstring`, `intl`, `gd`, `bcmath`, `gmp`, `sodium`, `zip`
- **Composer 2.11+**
- **Node.js 22+** (local verified with 26.11) and **npm**
- **MariaDB 11+ / MySQL 8+** (local: DBngin MariaDB 12.3.2 on `127.0.0.1:3306`)
- **Redis 7+** (local: DBngin Redis on `127.0.0.1:6379`)

## First-Time Setup

1. Ensure MariaDB and Redis are running in DBngin, and create the local database:
   ```sql
   CREATE DATABASE IF NOT EXISTS url_shortener CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS url_shortener_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Configure environment variables:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Set `DB_*`, `APP_URL=http://url-shortener.test`, and `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` in `.env` (never commit `.env`).
3. Install dependencies and build assets:
   ```bash
   composer install
   npm install
   npm run build
   ```
4. Run migrations and seeders:
   ```bash
   php artisan migrate:fresh --seed
   ```
   This seeds roles (`super-admin`, `admin`, `user`), default Core settings & feature flags, and the Super Admin account from `.env`.

## Local URLs

- **Application:** `http://url-shortener.test`
- **Admin Panel (Filament 5):** `http://url-shortener.test/admin`
- **Platform Settings:** `http://url-shortener.test/admin/settings`
- **Health Check:** `http://url-shortener.test/up`

## Everyday Commands

```bash
npm run dev               # Vite dev server with HMR
composer lint             # Fix code style with Laravel Pint
composer lint:check       # Check formatting without modifying files
composer analyse          # Larastan static analysis (level 7, app + modules)
php artisan test          # Full Pest suite (Unit, Feature, Modules, Arch)
composer check            # Run all quality gates sequentially
php artisan module:list   # List all modules and activation status
```

## Creating a New Module (Phases 1–7)

```bash
php artisan module:make <ModuleName>
composer dump-autoload
```
`wikimedia/composer-merge-plugin` automatically merges `modules/<ModuleName>/composer.json`. Add a `Modules\<ModuleName>\Filament\<ModuleName>FilamentPlugin` class to expose Filament admin UI automatically.

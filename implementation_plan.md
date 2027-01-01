# Implementation Plan: Zero-Terminal 2-Stage Web Installer

> Mirror of the Antigravity implementation plan artifact for repository tracking.

## 1. Objective
- Enable 100% browser-driven installation (zero SSH/terminal required) on fresh hosting panel deployments (`go.joypurhost.com`) even before `vendor/`, `.env`, `APP_KEY`, `public/build/`, `storage:link`, or `filament:assets` exist.

## 2. Scope
- **Stage 1 (`public/index.php` + `bootstrap/web_installer.php`):** Pure PHP 8.6 pre-vendor bootstrapper active ONLY when `storage/app/installed.lock` is absent AND (`vendor/autoload.php`, `.env`, or `APP_KEY` is missing). Performs server checks, browser-triggered `composer install --no-dev` (with SHA-384-verified `composer.phar` fallback), live PDO DB test, Redis auto-detection (with `file` + `database` queue fallback), `APP_KEY` generation, and atomic `0600` `.env` write, then redirects to `/install`.
- **Stage 2 (`modules/System`):** Zero-Vite-crash `install.blade.php`, `RedirectToInstallerIfUninstalled` middleware (`/` → `/install` when uninstalled), `POST /install/test-db`, `RunWebInstallAction` executing `migrate --force`, all 7 seeders, `storage:link`, `filament:assets`, Super Admin creation, and `storage/app/installed.lock` (`0600`).
- **Frontend Assets:** Track `public/build/` (~570 KB) in Git (pending user confirmation) so servers without Node.js/npm work out of the box.
- **Verification:** Pint, Larastan Level 7, Pest (`ZeroTerminalInstallerTest` + 20-module Arch), and EGM plugin audit.

## 3. Approval
- **Plan status:** Approved (2027-01-01)

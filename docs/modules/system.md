# System Module (`modules/System`)

> **Phase:** 7 · **Priority:** `1` · **Namespace:** `Modules\System`

The `System` module provides the **Hardened Web Installer**, **Ed25519-Signed 1-Click Updater with Maintenance Mode, Pre-Update Backup & Automatic Rollback** (per [ADR-0005](../architecture/decisions/ADR-0005-hardened-updater-and-template-editor.md)), **System Health Auditor**, and **CLI Release Signing Tools**.

---

## 1. Responsibilities

- **Hardened Web Installer (`/install`):** Rate-limited (`throttle:10,1`) setup wizard checking PHP 8.6 runtime extensions and directory writability, optionally persisting whitelisted `APP_NAME`/`APP_URL` to `.env` atomically (`SafeEnvWriter`, preserving `APP_KEY` and `0600` perms), running migrations & core/module seeders against the pre-configured database, creating the initial `super-admin`, and locking itself permanently via `storage/app/installed.lock`. Supports an optional one-time `INSTALLER_TOKEN` bootstrap secret (`403` when set and mismatched).
- **Fail-Closed Installer Lock (`EnsureNotInstalled`):** Returns HTTP `404` on all `/install` routes whenever `storage/app/installed.lock` exists **or** a `super-admin` user already exists in the database (and fails closed in `production` on DB outages).
- **Ed25519-Signed 1-Click Updater (`/admin/system-updater`):** Restricted strictly to `super-admin` (`canAccess`, `checkUpdates`, and `applyUpdate`, with `#[Locked]` Livewire manifest state). Verifies HTTPS (port 443, no userinfo) + DNS private-IP rejection + `UPDATE_ALLOWED_HOSTS` + SSRF policy + no HTTP redirects + anti-downgrade SemVer (`SystemVersionResolver`) + detached `ext-sodium` Ed25519 signature (`jph-release-v2`) + streamed download cap + SHA-256 checksum + safe index-based ZIP inspection before creating a `0600` pre-update backup, entering maintenance mode (`artisan down`), atomically overlaying files, running `migrate --force`, `optimize:clear`, `queue:restart`, and `opcache_reset()`, and automatically rolling back migrations + files on any error.
- **System Health & Security Auditor (`/admin/system-health`):** Live diagnostics for **PHP Runtime & Extensions**, **Database Connection**, **Cache Store**, **Storage Writable**, **Application Encryption Key (`APP_KEY`)**, **Debug Mode Posture**, **Web Installer Lock**, **Ed25519 Signed Updater**, and **Modular Monolith Registry**.
- **CLI Tooling:**
  - `php artisan system:sign-release <archive> --release-version=... --download-url=... --private-key-file=... [--min-php=8.6.0] [--notes=...]`
  - `php artisan system:install-lock [--by=cli]`

---

## 2. Database Schema

### `system_update_logs`
| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | Internal key |
| `public_id` | `CHAR(26)` UNIQUE | External ULID |
| `triggered_by_user_id` | `BIGINT UNSIGNED` NULL | FK → `users.id` (`nullOnDelete`) |
| `from_version` | `VARCHAR(32)` | Authoritative version before update |
| `to_version` | `VARCHAR(32)` | Target release version |
| `release_url` | `VARCHAR(2048)` | Verified HTTPS download URL |
| `sha256` | `VARCHAR(64)` | Verified release archive SHA-256 |
| `status` | `VARCHAR(32)` | `UpdateStatus` enum (`checking`, `backing_up`, `applying`, `completed`, `rolled_back`, `failed`) |
| `backup_path` | `VARCHAR(512)` NULL | Absolute path to `0600` pre-update backup ZIP |
| `error_message` | `TEXT` NULL | Failure / rollback diagnostic message |
| `started_at` / `completed_at` | `TIMESTAMP` NULL | Execution timestamps |

---

## 3. Contracts & Services

| Contract | Concrete Implementation | Purpose |
|---|---|---|
| `Modules\System\Contracts\ReleaseVerifier` | `Ed25519ReleaseVerifier` | Validates HTTPS/port-443/no-userinfo/DNS-private-IP/SSRF/allowed host, anti-downgrade SemVer, `min_php`, detached Ed25519 signature over `jph-release-v2` (`version`, `sha256`, `min_php`, `download_url`, `sha256(release_notes)`), and archive SHA-256 |
| `Modules\System\Contracts\ArchiveExtractor` | `SafeZipArchiveExtractor` | Inspects ZIP entries by numeric index against duplicate paths, Zip-Slip (`../`), absolute paths, symlinks, actual chunk-counted Zip-Bomb ceiling (`max_uncompressed_bytes`), entry count cap (`max_entries`), and protected prefixes (`.env`, `.git/`, `storage/`, `bootstrap/cache/`, `public/storage/`) |
| `Modules\System\Contracts\EnvironmentWriter` | `SafeEnvWriter` | Atomic temp-file + rename `.env` writer (`0600`) enforcing explicit `system.installer.allowed_env_keys` whitelist, rejecting `\r`/`\n`/`\0` control characters and symlinks |

---

## 4. Filament Admin Integration

- **Plugin:** `Modules\System\Filament\SystemFilamentPlugin` (auto-discovered via `ModuleFilamentPluginDiscovery`).
- **Pages:**
  - `/admin/system-health` (`SystemHealthPage`) — visible to `super-admin` and `admin`.
  - `/admin/system-updater` (`SystemUpdaterPage`) — strictly restricted to **`super-admin`** (`canAccess()`, `checkUpdates()`, and `applyUpdate()` all enforce `RoleName::SuperAdmin`).

---

## 5. Configuration (`modules/System/config/config.php`)

- `system.version` (`APP_VERSION`, default `1.0.0`) & `system.version_file` (`storage/app/system-version.txt`)
- `system.min_php` (`8.6.0`)
- `system.installer.lock_file` (`storage/app/installed.lock`)
- `system.installer.install_token` (`INSTALLER_TOKEN`, optional bootstrap secret)
- `system.installer.allowed_env_keys` (`['APP_NAME', 'APP_URL', 'APP_VERSION']`)
- `system.installer.required_extensions` (`['pdo_mysql', 'mbstring', 'openssl', 'gd', 'sodium', 'zip', 'intl']`)
- `system.updater.channel_url` (`UPDATE_CHANNEL_URL`)
- `system.updater.allowed_hosts` (`UPDATE_ALLOWED_HOSTS`, comma-separated)
- `system.updater.public_key` (`UPDATE_PUBLIC_KEY`, base64 or hex 32-byte Ed25519 public key)
- `system.updater.backup_dir` (`storage/app/system-backups`)
- `system.updater.staging_dir` (`storage/app/system-updater-tmp`)
- `system.updater.max_archive_bytes` (`UPDATE_MAX_ARCHIVE_BYTES`, default `52428800` / 50 MB)
- `system.updater.max_entries` (`UPDATE_MAX_ENTRIES`, default `5000`)
- `system.updater.max_uncompressed_bytes` (`UPDATE_MAX_UNCOMPRESSED_BYTES`, default `209715200` / 200 MB)
- `system.updater.protected_prefixes` (`['.env', '.git/', 'storage/', 'bootstrap/cache/', 'public/storage/']`)

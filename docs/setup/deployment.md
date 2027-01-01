# Production Deployment Guide (JoypurHost Custom Web Panel)

> **Status:** Production-ready (Phase 7 Complete & EGM Audited) · **Target:** JoypurHost internal single-installation SaaS on Linux VPS managed via JoypurHost Custom Web Panel.

---

## 1. Target Production Architecture

| Layer | Recommended Stack | Notes |
|---|---|---|
| **OS** | Ubuntu 24.04 LTS / Debian 12 (64-bit) | Keep unattended security upgrades enabled |
| **Web Server / TLS** | **Nginx** (primary vhost) + optional **Caddy 2** reverse proxy for custom domains | Terminate TLS 1.3; redirect HTTP → HTTPS |
| **PHP Runtime** | **PHP 8.6-FPM** + OPcache + JIT | Installer-checked required extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `sodium`, `zip`, `intl` (plus standard `bcmath`, `curl`, `xml`, `fileinfo`, `pcntl` for queues/integrations) |
| **Database** | **MariaDB 11.4+ / 12+** or **MySQL 8.0+** | `utf8mb4_unicode_ci`, InnoDB strict mode, dedicated least-privilege DB user |
| **Cache / Queue / Session** | **Redis 7+** (via `predis/predis`) | Password-authenticated, bound to `127.0.0.1` or private VLAN |
| **Queue Workers** | **Supervisor** | Manages `php artisan queue:work redis` workers (analytics, webhooks, mail) |
| **Scheduler** | **System Cron** | Executes `php artisan schedule:run` every minute as the web app user |

---

## 2. Production Environment Configuration (`.env`)

Start from `.env.example` and configure every environment-specific value via your JoypurHost panel secrets store (never commit `.env` to Git):

```dotenv
APP_NAME="JoypurHost URL Shortener"
APP_ENV=production
APP_KEY=base64:<generated-32-byte-key>
APP_DEBUG=false
APP_URL=https://short.joypurhost.com
APP_VERSION=1.0.0

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jph_shortener
DB_USERNAME=jph_shortener_app
DB_PASSWORD=<strong-random-password>

SESSION_DRIVER=redis
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=redis
QUEUE_CONNECTION=redis

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<strong-redis-password>
REDIS_PORT=6379

# GeoIP (optional MaxMind GeoLite2-City.mmdb path)
MAXMIND_GEOLITE2_CITY_PATH=/var/lib/geoip/GeoLite2-City.mmdb

# Optional one-time bootstrap secret for /install (remove after installation locks)
INSTALLER_TOKEN=<random-one-time-token>

# Hardened 1-Click Updater (ADR-0005 — JoypurHost Internal Release Channel)
UPDATE_CHANNEL_URL=https://releases.joypurhost.com/url-shortener/manifest.json
UPDATE_ALLOWED_HOSTS=releases.joypurhost.com
UPDATE_PUBLIC_KEY=<base64-32-byte-ed25519-public-key>
```

> [!CAUTION]
> After initial super-admin creation, **remove `ADMIN_EMAIL`, `ADMIN_NAME`, `ADMIN_PASSWORD`, and `INSTALLER_TOKEN` from `.env`** and confirm `storage/app/installed.lock` exists (`php artisan system:install-lock`).

---

## 3. Web Server & Runtime Configuration

### 3.1 Nginx Virtual Host (Primary Domain)

Store shared security headers in `/etc/nginx/snippets/jph-security-headers.conf` so static asset `location` blocks do **not** drop server-level headers:

```nginx
# /etc/nginx/snippets/jph-security-headers.conf
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name short.joypurhost.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name short.joypurhost.com;

    root /var/www/url-shortener/public;
    index index.php;

    ssl_certificate     /etc/ssl/joypurhost/short.joypurhost.com/fullchain.pem;
    ssl_certificate_key /etc/ssl/joypurhost/short.joypurhost.com/privkey.pem;
    ssl_protocols       TLSv1.2 TLSv1.3;

    include /etc/nginx/snippets/jph-security-headers.conf;

    client_max_body_size 16M;

    # Deny access to dotfiles and internal lock/backup files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.6-fpm-shortener.sock;
        fastcgi_read_timeout 60s;
    }

    location ~* \.(?:css|js|woff2?|svg|png|jpg|jpeg|webp|ico)$ {
        include /etc/nginx/snippets/jph-security-headers.conf;
        expires 30d;
        add_header Cache-Control "public, immutable" always;
        access_log off;
    }
}
```

### 3.2 Custom Domains TLS Notes (Reverse Proxy)

- Every customer custom domain added in `/domains` must pass DNS TXT (`_joypurhost-verify.<host>`) or CNAME verification before routing traffic.
- Provision TLS certificates for verified custom domains via JoypurHost Custom Web Panel's ACME/Let's Encrypt automation (per-domain Nginx vhost) or Caddy with an internal allowlist check service querying verified `domains` rows (`status = 'active'`). *(Note: no public unauthenticated `/api/v1/domains/tls-verify` route is shipped by default so arbitrary external callers cannot enumerate active custom domains.)*
- If placing Nginx/Caddy behind a reverse proxy, explicitly configure trusted proxy IPs inside `bootstrap/app.php` via `$middleware->trustProxies(at: ['127.0.0.1'])` so client IPs and `X-Forwarded-Proto` cannot be spoofed.

### 3.3 PHP 8.6-FPM & OPcache Baseline

```ini
; /etc/php/8.6/fpm/conf.d/99-url-shortener.ini
memory_limit = 256M
upload_max_filesize = 16M
post_max_size = 16M
expose_php = Off

opcache.enable = 1
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 32
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
```

> When `opcache.validate_timestamps = 0`, reload PHP-FPM (`systemctl reload php8.6-fpm`) after every deployment or 1-Click Update.

### 3.4 Redis Hardening (`/etc/redis/redis.conf`)

Because Redis backs **queues, sessions, and distributed locks** (`system:update:lock`, `system:install:lock`), use `noeviction` (or dedicate a separate Redis instance for cache if LRU eviction is desired):

```conf
bind 127.0.0.1 ::1
protected-mode yes
requirepass <strong-redis-password>
maxmemory 512mb
maxmemory-policy noeviction
```

---

## 4. Initial Deployment & Installation Modes

You can initialize a fresh installation via **CLI (recommended for automated VPS provisioning)** or the **Hardened Web Installer (`/install`)**:

### Option A — Automated CLI Deployment (Recommended)

> [!WARNING]
> Run `php artisan key:generate --force` **only once** on a brand-new installation. Regenerating `APP_KEY` later permanently invalidates all encrypted database settings (`settings.is_encrypted`).
> Set `ADMIN_EMAIL`, `ADMIN_NAME`, and `ADMIN_PASSWORD` temporarily before running `db:seed --force` (required by `SuperAdminSeeder`), then remove them immediately after seeding.

```bash
cd /var/www/url-shortener
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan key:generate --force   # First-time install ONLY!
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force        # Requires ADMIN_EMAIL & ADMIN_PASSWORD
php artisan system:install-lock --by="deploy-cli"
php artisan optimize
php artisan filament:optimize
```

### Option B — Zero-Terminal 2-Stage Web Installer (Browser Only — No SSH Needed)

1. Pull or upload the repository files (compiled `public/build/` assets are included in Git) and point your domain's **Document Root** to `/public` (e.g., `/go.joypurhost.com/public`).
2. Create an empty MariaDB/MySQL database and user in your hosting panel (Enhance Panel / JoypurHost Custom Web Panel).
3. Open `https://your-domain.com/` (or `/install`) directly in your browser:
   - **Stage 1 (`bootstrap/web_installer.php` — Pure PHP 8.6):** Runs automatically only when `storage/app/installed.lock` is absent and `vendor/` or `.env`/`APP_KEY` is missing. Checks PHP 8.6 extensions, runs `composer install --no-dev` directly from the browser (with `flock()` mutex, non-blocking pipes, and SHA-384-verified `composer.phar` fallback), verifies MariaDB/MySQL via live PDO (`ATTR_LOCAL_INFILE => false`), tests Redis via real `AUTH` + `PING` (automatically selecting `file` cache/session + `database` queue when Redis is absent or locked), generates a 32-byte `APP_KEY`, writes `.env` (`0600`) atomically, and redirects to `/install`.
   - **Stage 2 (`/install` — Laravel `modules/System`):** Runs `migrate --force`, seeds all 7 core/module seeders, creates your `super-admin` inside `DB::transaction()`, writes `storage/app/installed.lock` (`0600`) immediately (permanently locking Stage 1 & Stage 2 to **HTTP 404**), publishes Filament admin assets (`filament:assets`), links `public/storage` (`storage:link`), and removes temporary bootstrap files (`storage/app/installer/`).

---

## 5. Queue Workers (Supervisor) & Scheduler (Cron)

### 5.1 Supervisor Configuration (`/etc/supervisor/conf.d/jph-shortener-worker.conf`)

```ini
[program:jph-shortener-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/url-shortener/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=90
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/url-shortener/storage/logs/worker.log
stopwaitsecs=120
```

Reload Supervisor after adding the config:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start jph-shortener-worker:*
```

### 5.2 System Cron (`/etc/cron.d/jph-shortener`)

```cron
* * * * * www-data cd /var/www/url-shortener && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Hardened Ed25519 Release Signing & 1-Click Updater (ADR-0005)

The 1-Click Updater (`modules/System`) **never** pulls unsigned ZIP archives or executes arbitrary remote scripts. Every release must be signed offline on JoypurHost's build server with an **Ed25519 private key** (kept strictly off production web servers).

### 6.1 One-Time Ed25519 Keypair Generation (Build Server Only)

```bash
php -r '
$kp = sodium_crypto_sign_keypair();
file_put_contents("jph-release.key", base64_encode(sodium_crypto_sign_secretkey($kp)) . PHP_EOL);
chmod("jph-release.key", 0600);
echo "PUBLIC KEY (put in production UPDATE_PUBLIC_KEY):" . PHP_EOL;
echo base64_encode(sodium_crypto_sign_publickey($kp)) . PHP_EOL;
'
```

- Store `jph-release.key` (64-byte secret key, base64) in your CI/build-server vault only.
- Place the printed 32-byte public key into production `.env` as `UPDATE_PUBLIC_KEY`.

### 6.2 Building & Signing a Release Archive

> [!IMPORTANT]
> Build production assets (`npm ci && npm run build`) and install production dependencies (`composer install --no-dev --optimize-autoloader`) on the build server first, then exclude protected paths (`bootstrap/cache/*`, `public/storage`, `.env`, `storage/`, `.git/`) so `SafeZipArchiveExtractor` accepts the archive cleanly.

```bash
# 1. Package clean release files (including vendor/ and public/build/, excluding protected prefixes & symlinks)
zip -r url-shortener-1.1.0.zip \
  app bootstrap config database modules public resources routes vendor composer.json composer.lock modules_statuses.json \
  -x "bootstrap/cache/*" "public/storage" "public/storage/*" "*.DS_Store"

# 2. Sign archive and generate manifest.json
php artisan system:sign-release url-shortener-1.1.0.zip \
  --release-version=1.1.0 \
  --download-url="https://releases.joypurhost.com/url-shortener/url-shortener-1.1.0.zip" \
  --private-key-file=/secure/vault/jph-release.key \
  --min-php=8.6.0 \
  --notes="Security hardening and performance improvements." > manifest.json
```

Upload both `url-shortener-1.1.0.zip` and `manifest.json` to `https://releases.joypurhost.com/url-shortener/`.

### 6.3 Applying & Rolling Back Updates

1. Take a fresh database backup before triggering any major release update (see §7).
2. Sign in as **`super-admin`** and open `/admin/system-updater` (standard `admin` users receive HTTP `403`).
3. Click **Check for Signed Updates** to inspect the cryptographically verified manifest (`version`, `sha256`, `release_notes`).
4. Click **Apply Signed Update**. `ApplySignedUpdateAction` enforces:
   - Distributed `Cache::lock` (`system:update:lock`) preventing concurrent updates.
   - HTTPS-only (port 443, no userinfo) + DNS private-IP rejection + `UPDATE_ALLOWED_HOSTS` + SSRF `UrlSafetyChecker` + `Http::withoutRedirecting()`.
   - Anti-downgrade SemVer check against the authoritative installed version (`SystemVersionResolver`).
   - Detached **Ed25519** signature verification over canonical payload `jph-release-v2` (binding `version`, `sha256`, `min_php`, `download_url`, and `sha256(release_notes)`).
   - Streamed download to private staging (`storage/app/system-updater-tmp/`, `0700`) with incremental `max_archive_bytes` enforcement + `hash_equals` SHA-256 verification.
   - Safe ZIP extraction by entry index enforcing duplicate-path rejection, Zip-Slip/symlink/protected-prefix checks, and chunk-counted uncompressed byte ceiling (`max_uncompressed_bytes`).
   - Pre-update file backup archive (`storage/app/system-backups/`, `0600`) created **before** entering maintenance mode (`artisan down`) and atomically overlaying target files via temp-file + `rename`.
   - Automatic migration batch rollback (`migrate:rollback --step=1`) + file backup restoration + empty directory pruning (`UpdateStatus::RolledBack`, or `UpdateStatus::Failed` if rollback itself errors) on overlay or migration failure, always restoring `artisan up` in `finally`.
   - Automatic `optimize:clear`, `queue:restart`, `opcache_reset()`, and authoritative version bump on success.
5. Reload PHP-FPM (`systemctl reload php8.6-fpm`) when `opcache.validate_timestamps = 0`.

### 6.4 Universal Git Deployments (`/admin/git-deployments` & Push Webhooks)

For direct Git-based maintenance without packaging ZIP releases, `modules/System` includes a **`super-admin`-only Universal Git Deployment Manager** sharing the exact same distributed lock (`system:update:lock`) with the Ed25519 Signed ZIP Updater:

1. Configure `SYSTEM_GIT_BASE_PATH` (read-only from `.env`), optional `SYSTEM_GIT_ALLOWED_HOSTS=github.com`, and `SYSTEM_GIT_DEPLOY_STRATEGY` (`in_place` for single-directory vhosts or `atomic_symlink` for zero-downtime `releases/` + `shared/` + `current` vhosts).
2. Open `/admin/git-deployments` as `super-admin`, click **Generate New Keypair** to create a `0600` Ed25519 deploy key in `storage/app/private/git-deploy/`, and add the public key to GitHub → **Settings → Deploy keys**.
3. Set the repository URL (`git@github.com:<org>/<repo>.git`), target branch (`main`), pipeline toggles, and a strong **Webhook Secret** (stored encrypted at rest).
4. Optional auto-deploy: add the stateless fail-closed webhook URL (`https://<domain>/webhooks/system/git/github` with `X-Hub-Signature-256` and `push` events only) in GitHub Webhooks.
5. Trigger manual deploys or instant 1-click rollbacks from `/admin/git-deployments` or via CLI (`php artisan system:git-status`, `php artisan system:git-deploy`, `php artisan system:git-rollback`). Remember to reload PHP-FPM (`systemctl reload php8.6-fpm`) when `opcache.validate_timestamps = 0` since CLI queue workers cannot invalidate PHP-FPM OPcache.

---

## 7. Automated Daily Encrypted Backup & Verified Restore Drill

> [!IMPORTANT]
> The existence of a backup file is **not** proof of recoverability. Schedule a monthly restore drill into a staging database.

### 7.1 Daily Encrypted Database Backup Script (`/usr/local/bin/jph-shortener-backup.sh`)

- Parses `.env` safely without executing it (`grep`/`cut`, never `source`).
- Passes MariaDB credentials via a `0600` temporary `--defaults-extra-file` (never `--password=...` on CLI, preventing `/proc/<pid>/cmdline` leaks).
- Encrypts dumps at rest with AES-256-CBC PBKDF2 using a passphrase file stored at `/etc/joypurhost/backup.pass` (`0600`).

```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/jph-shortener}"
ENV_FILE="${ENV_FILE:-/var/www/url-shortener/.env}"
PASS_FILE="${PASS_FILE:-/etc/joypurhost/backup.pass}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

read_env() {
  local key="$1"
  grep -E "^${key}=" "${ENV_FILE}" | head -n1 | cut -d'=' -f2- | sed -E 's/^"(.*)"$/\1/; s/^'\''(.*)'\''$/\1/'
}

DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

CNF_TMP="$(mktemp)"
chmod 600 "${CNF_TMP}"
trap 'rm -f "${CNF_TMP}"' EXIT

cat > "${CNF_TMP}" <<EOF
[client]
host=${DB_HOST}
port=${DB_PORT}
user=${DB_USERNAME}
password=${DB_PASSWORD}
EOF

OUT_FILE="${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz.enc"
mariadb-dump --defaults-extra-file="${CNF_TMP}" --single-transaction --routines --triggers "${DB_DATABASE}" \
  | gzip -9 \
  | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass "file:${PASS_FILE}" -out "${OUT_FILE}"

chmod 600 "${OUT_FILE}"
find "${BACKUP_DIR}" -type f -name 'db_*.sql.gz.enc' -mtime +"${RETENTION_DAYS}" -delete
echo "Encrypted backup written: ${OUT_FILE}"
```

### 7.2 Restore Verification Procedure (Staging / Recovery)

```bash
# Decrypt and restore latest backup into a verification database using a 0600 ~/.my.cnf
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 \
  -pass file:/etc/joypurhost/backup.pass \
  -in /var/backups/jph-shortener/db_YYYYMMDD_HHMMSS.sql.gz.enc \
  | gunzip -c \
  | mariadb --defaults-extra-file=/root/.my-verify.cnf jph_shortener_verify

# Verify table count
mariadb --defaults-extra-file=/root/.my-verify.cnf jph_shortener_verify \
  -e "SELECT COUNT(*) AS table_count FROM information_schema.tables WHERE table_schema = 'jph_shortener_verify';"
```

---

## 8. Post-Deployment Verification Checklist

Run these checks immediately after every production deployment:

1. `curl -fsS https://short.joypurhost.com/up` → HTTP `200`
2. `curl -s -o /dev/null -w "%{http_code}\n" https://short.joypurhost.com/install` → HTTP `404` (Installer locked)
3. Visit `/admin/system-health` as `super-admin` → confirm **PHP Runtime & Extensions**, **Database Connection**, **Cache Store**, **Storage Writable**, **Application Encryption Key**, **Debug Mode Posture**, **Web Installer Lock**, **Ed25519 Signed Updater**, and **Modular Monolith Registry** checks are green.
4. `sudo supervisorctl status jph-shortener-worker:*` → all workers `RUNNING`.
5. Create a test short link, visit it, and verify click counter + Analytics hit record asynchronously via Redis queue.

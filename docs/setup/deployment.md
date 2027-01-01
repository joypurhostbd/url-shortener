# Production Deployment Guide (JoypurHost Custom Web Panel)

> **Status:** Architectural outline (Phase 0). Detailed provisioning scripts, queue supervisor configs, custom-domain TLS automation, and release signing procedures will be finalized in **Phase 7**.

## Target Production Stack

- **Control Panel:** JoypurHost Custom Web Panel (Linux VPS)
- **Web Server / Reverse Proxy:** Nginx or Caddy (with on-demand TLS for user custom domains in Phase 3)
- **PHP Runtime:** PHP 8.6-FPM with OPcache enabled (`pdo_mysql`, `intl`, `gd`, `bcmath`, `gmp`, `sodium`, `zip`, `pcntl`)
- **Database:** MariaDB 11+ or MySQL 8+ (`utf8mb4_unicode_ci`)
- **Cache / Queue / Session:** Redis 7+
- **Queue Workers:** Supervisor managing Laravel queue workers (or Laravel Horizon on Linux in Phase 7)
- **Scheduler:** System cron calling `php artisan schedule:run` every minute

## Mandatory Production Hardening Checklist

- `APP_ENV=production`, `APP_DEBUG=false`, strong `APP_KEY`
- Dedicated least-privilege MariaDB user (never `root`)
- Redis password authentication enabled and bound to loopback/private network
- `ADMIN_*` bootstrap env variables removed after initial super-admin creation
- `UPDATE_PUBLIC_KEY` (Ed25519) configured before enabling 1-Click Updater (Phase 7)
- Automated daily encrypted DB backups with verified restore drills
- Zero-downtime deployment steps:
  1. `composer install --no-dev --optimize-autoloader`
  2. `npm ci && npm run build`
  3. `php artisan migrate --force`
  4. `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`, `event:cache`)
  5. `php artisan queue:restart`

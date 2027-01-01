# JoypurHost URL Shortener — Documentation

Welcome to the engineering and operations documentation for **JoypurHost URL Shortener**, a PHP 8.6 + Laravel 13 modular monolith SaaS.

## Contents

### Planning & Tracking
- [Implementation Plan](../implementation_plan.md) — Current approved phase plan
- [Roadmap & Feature Matrix](roadmap.md) — 8-phase delivery plan and 26-feature tracker
- [Progress Log](progress-log.md) — Chronological record of completed phases and verification evidence
- [Changelog](../CHANGELOG.md) — Release history

### Architecture
- [Architecture Overview](architecture/overview.md) — Modular monolith topology, redirect hot-path, and ERD
- [Module Catalog](architecture/modules.md) — All 20 planned modules, contracts, events, and boundaries
- Architecture Decision Records (ADRs):
  - [ADR-0001: Modular Monolith with nwidart/laravel-modules](architecture/decisions/ADR-0001-modular-monolith.md)
  - [ADR-0002: Workspace-Scoped Single-Database Tenancy](architecture/decisions/ADR-0002-workspace-tenancy.md)
  - [ADR-0003: Filament 5 Admin Panel with Dynamic Module Plugins](architecture/decisions/ADR-0003-filament-admin-panel.md)
  - [ADR-0004: MariaDB / MySQL Primary Database & Redis Hot Layer](architecture/decisions/ADR-0004-mariadb-mysql-primary-database.md)
  - [ADR-0005: Hardened 1-Click Updater & Safe Template Editor](architecture/decisions/ADR-0005-hardened-updater-and-template-editor.md)

### Module References
- [Core Module](modules/core.md) — Settings store, feature flags, caching, and admin integration
- [Domain Module](modules/domain.md) — System domains and Redis-cached host resolution
- [Moderation Module](modules/moderation.md) — URL safety, SSRF guard, blacklist rules, and Captcha strategy
- [Link Module](modules/link.md) — Short links, redirect engine, password protection, and anonymous history
- [Analytics Module](modules/analytics.md) — Queued polymorphic hit ingestion, GeoIP, UA parsing, rollups, and CSV export
- [QrCode Module](modules/qr-code.md) — 9-type customizable QR generator, logo embedding, dynamic scan tracking, SVG/PNG export
- [BioPage Module](modules/bio-page.md) — Link-in-Bio profiles, 8 widget blocks, theme builder, `/@slug` public pages
- [Team Module](modules/team.md) — Workspaces, team roles, hashed invitations, and workspace-scoped tenancy
- [Pixel Module](modules/pixel.md) — 16 validated tracking pixel providers and safe snippet rendering
- [Splash Module](modules/splash.md) — Custom splash pages, 5 CTA overlays, and 6-platform auto-media embeds
- [Campaign Module](modules/campaign.md) — Shareable `/c/{slug}` hubs, sequential/weighted `/r/{slug}` rotators, and aggregated analytics
- [Billing Module](modules/billing.md) — SaaS plans, quota/feature entitlements, immutable invoices, PayPal, bKash Tokenized, Bank Transfer approvals, and idempotent webhooks
- [Identity Module](modules/identity.md) — Google, Facebook, and X (PKCE) OAuth 2.0 social logins extending Fortify auth
- [Developer Module](modules/developer.md) — Sanctum API key management, versioned REST API v1, and OpenAPI 3.1 specification
- [Integration Module](modules/integration.md) — Slack slash commands, Zapier REST hooks, queued HMAC-signed webhooks, and WordPress companion plugin
- [AI Copilot Module](modules/ai-copilot.md) — OpenAI, Gemini, and Claude slug/bio/insights generator with atomic monthly credit metering and rate limits
- [Localization Module](modules/localization.md) — Easy Translation DB language manager, JSON import/export, and automatic locale switcher
- [Appearance Module](modules/appearance.md) — 3 color schemes (default/light/dark), child themes, ADR-0005 Safe Template Editor, and ad slots
- [CMS Module](modules/cms.md) — Built-in Blog, Custom Pages, and searchable Dedicated Help Center / FAQ
- [System Module](modules/system.md) — Hardened Web Installer, Ed25519-Signed 1-Click Updater with Pre-Update Backup & Rollback, System Health Auditor, and CLI Release Signer

### Setup & Operations
- [Local Development Guide](setup/local-development.md) — Herd, DBngin MariaDB/Redis, seeding, and testing
- [Deployment Guide](setup/deployment.md) — Complete JoypurHost custom web panel production runbook (Nginx, Caddy TLS, PHP 8.6-FPM, Redis, Supervisor, Cron, Ed25519 signing, backup & restore)
- [Security Audit Matrix](setup/security-audit.md) — Full 20-module OWASP Top 10:2021 and ADR-0005 security audit report

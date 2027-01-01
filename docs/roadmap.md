# Roadmap & Feature Matrix

> **Last updated:** 2027-01-01 · **Current Phase:** Phase 6 Verified (Next: Phase 7 Hardened Web Installer, Signed 1-Click Updater & Production Hardening)

## Delivery Phases

| Phase | Scope | Status |
|---|---|---|
| **Phase 0** | Laravel 13 skeleton, modular monolith infra, `Core` module (settings/flags), auth, roles, Filament 5 admin shell, Redis, CI, docs, Git | **Verified** |
| **Phase 1** | Core Link Shortener, redirect engine, password/expiry, system domains, anonymous shortening & last-10 history, URL validation/blacklist, Captcha, Private Service mode | **Verified** |
| **Phase 2** | Click analytics ingestion (queued), GeoIP/Device parsing, daily rollups & charts, Advanced QR Generator, Bio Profile / Link in Bio | **Verified** |
| **Phase 3** | Workspaces & Teams, Custom Domains (DNS verification), Campaigns & Link Rotator, Geo/Device Targeting, Custom Params & UTMs, Splash & Overlay & Media Pages, Pixel Tracking | **Verified** |
| **Phase 4** | SaaS Plans, feature/quota enforcement, Invoices, PayPal, bKash (tokenized), Bank Transfer (manual approval), verified idempotent webhooks | **Verified** |
| **Phase 5** | Developer REST API v1 + OpenAPI docs, Slack slash commands, Zapier REST hooks, outgoing webhooks, WordPress plugin, AI Copilot (metered credits), Social Logins | **Verified** |
| **Phase 6** | Full-featured Blog, Custom Pages, Dedicated Help Center, Easy Translation (DB language manager), 3-scheme Themes + Child Themes + Safe Template Editor, Ads | **Verified** |
| **Phase 7** | Hardened Web Installer, Signed 1-Click Updater with Backup/Rollback (JoypurHost internal release channel), load testing, security audit, full production docs | Planned |

---

## 26-Feature Status Matrix

Status legend: `Planned` · `In Progress` · `Done` · `Verified`

| # | Feature | Target Module(s) | Phase | Status |
|---|---|---|---|---|
| 1 | AI Copilot (OpenAI / Gemini / Claude, credits & rate limits) | `AiCopilot`, `Billing` | 5 | Verified |
| 2 | Bio Profile / Link in Bio Generator | `BioPage`, `Analytics` | 2 | Verified |
| 3 | Advanced QR Generator (types, colors, logo, shapes, scan stats) | `QrCode`, `Analytics` | 2 | Verified |
| 4 | SaaS Billing (PayPal, bKash, Bank Transfer) | `Billing` | 4 | Verified |
| 5 | Team Feature (workspaces, invites, roles) | `Team`, `Core` | 3 | Verified |
| 6 | Custom Domains (user + admin domain pools, DNS verify) | `Domain` | 1, 3 | Verified |
| 7 | Campaigns & Link Rotator | `Campaign`, `Link` | 3 | Verified |
| 8 | Splash, CTA Overlays & Media Auto-Pages | `Splash`, `Link` | 3 | Verified |
| 9 | Geotargeting (country/state) & Device Targeting | `Link`, `Analytics` | 3 | Verified |
| 10 | Custom Parameters & UTM Builder | `Link` | 3 | Verified |
| 11 | Pixel Tracking (16 ad/analytics providers) | `Pixel`, `Link` | 3 | Verified |
| 12 | Slack, WordPress & Zapier Integrations | `Integration`, `integrations/wordpress` | 5 | Verified |
| 13 | Private Service Mode (admin-only account creation) | `Core`, `Identity` | 0 (flag), 1 (enforced) | Verified |
| 14 | Anonymous User History (last 10 URLs) | `Link`, `Core` | 1 | Verified |
| 15 | Social Logins (Google, Facebook, X) | `Identity` | 5 | Verified |
| 16 | Easy Translation (DB language manager & menu) | `Localization` | 6 | Verified |
| 17 | Full-Featured Blog | `Cms` | 6 | Verified |
| 18 | Dedicated Help Center | `Cms` | 6 | Verified |
| 19 | Advanced API System (Sanctum API keys + v1 endpoints) | `Developer` | 0 (Sanctum), 5 (API) | Verified |
| 20 | URL Validation, Blacklist & Captcha (reCAPTCHA v3 / Turnstile) | `Moderation` | 1 | Verified |
| 21 | Full-Featured Administration Panel (Filament 5) | Host + Module Plugins | 0 (shell), 1–7 | In Progress |
| 22 | Responsive Template (3 Schemes incl. Dark Mode + Safe Template Editor + Child Themes) | `Appearance` | 6 | Verified |
| 23 | Quick & Easy Web Installer | `System` | 7 | Planned |
| 24 | Hardened 1-Click Updater (signed releases + rollback) | `System` | 7 | Planned |
| 25 | Feature Toggles & Platform Settings | `Core` | 0 | Verified |
| 26 | Enterprise-Level Documentation | `docs/`, `Cms` | 0–7 (continuous) | In Progress |

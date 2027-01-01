# Module Catalog

All modules reside under `modules/<StudlyName>/` with root PSR-4 namespace `Modules\<StudlyName>\`. Module `composer.json` files are automatically merged by `wikimedia/composer-merge-plugin`.

## Active Modules

| Module | Status | Owned Tables | Public Contracts | Filament Plugin |
|---|---|---|---|---|
| **Core** | Active (Phase 0) | `settings` | `SettingsRepository`, `FeatureManager` | `Modules\Core\Filament\CoreFilamentPlugin` |

## Planned Modules (Phases 1–7)

| Module | Phase | Primary Responsibilities |
|---|---|---|
| **Link** | 1, 3 | Short links, slug generation, redirect engine, password/expiry/limits, geo/device rules, rotator, UTMs, anonymous last-10 history |
| **Domain** | 1, 3 | Admin system domains, user custom domains, DNS TXT/CNAME verification, root/404 domain redirects |
| **Moderation** | 1 | URL validation, domain/TLD/keyword/regex blacklists, optional Safe Browsing, abuse reports, reCAPTCHA v3 / Turnstile |
| **Analytics** | 2 | Queued click/scan ingestion, bot filtering, GeoIP (MaxMind), device/browser/OS detection, daily rollups, CSV export |
| **QrCode** | 2 | Multi-type QR codes, colors/logo/shapes, dynamic short-link QR, scan tracking, PNG/SVG/PDF export |
| **BioPage** | 2 | Link-in-bio profiles, modular widget blocks, themes/colors, custom slug/domain, traffic analytics |
| **Team** | 3 | Workspaces, invitations, team roles (owner/admin/editor/viewer), workspace switcher |
| **Campaign** | 3 | Link groups, public campaign landing pages, aggregated analytics, rotator links |
| **Splash** | 3 | Custom splash pages, CTA overlays, media auto-pages (YouTube, Vimeo, TikTok, etc.) |
| **Pixel** | 3 | 15+ tracking pixel providers attached to links, bio pages, and campaigns |
| **Billing** | 4 | Plans, quota/feature enforcement, subscriptions, invoices, PayPal, bKash (tokenized), Bank Transfer (manual approval) |
| **Developer** | 5 | Sanctum API key management, versioned REST API v1, per-plan rate limits, OpenAPI documentation |
| **Integration** | 5 | Slack slash commands, Zapier REST hooks, outgoing webhooks, WordPress companion plugin (`integrations/wordpress/`) |
| **AiCopilot** | 5 | `laravel/ai` integration (OpenAI/Gemini/Anthropic), slug/bio/insight generation, monthly credit ledger & rate limits |
| **Identity** | 5 | Social logins via Socialite (Google, Facebook, X) extending host Fortify auth |
| **Cms** | 6 | Blog posts/categories/SEO, custom pages, Help Center categories/articles/FAQ |
| **Localization** | 6 | DB-backed language manager, translation editor, JSON import/export, dynamic locale switcher |
| **Appearance** | 6 | 3 color schemes (default/light/dark), child themes, safe whitelist-based template editor, ad slots |
| **System** | 7 | Hardened Web Installer, Ed25519-signed 1-Click Updater with pre-update backup and automatic rollback |

## Filament Auto-Discovery Convention

To register Filament resources, pages, or widgets from any module:
1. Create `modules/<Name>/app/Filament/<Name>FilamentPlugin.php` implementing `Filament\Contracts\Plugin`.
2. Register the module's resources/pages/widgets inside `register(Panel $panel): void`.
3. `App\Filament\Support\ModuleFilamentPluginDiscovery` automatically discovers and attaches it for every enabled module in `modules_statuses.json`.

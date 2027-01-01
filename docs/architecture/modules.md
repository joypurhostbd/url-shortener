# Module Catalog

All modules reside under `modules/<StudlyName>/` with root PSR-4 namespace `Modules\<StudlyName>\`. Module `composer.json` files are automatically merged by `wikimedia/composer-merge-plugin`.

## Active Modules

| Module | Status | Owned Tables | Public Contracts | Filament Plugin |
|---|---|---|---|---|
| **Core** | Active (Phase 0) | `settings` | `SettingsRepository`, `FeatureManager` | `Modules\Core\Filament\CoreFilamentPlugin` |
| **Domain** | Active (Phase 1) | `domains` | `DomainResolver` | `Modules\Domain\Filament\DomainFilamentPlugin` |
| **Moderation** | Active (Phase 1) | `blacklist_rules` | `UrlSafetyChecker`, `CaptchaVerifier` | `Modules\Moderation\Filament\ModerationFilamentPlugin` |
| **Link** | Active (Phase 1) | `links` | `SlugGenerator`, `LinkRepository` | `Modules\Link\Filament\LinkFilamentPlugin` |
| **Analytics** | Active (Phase 2) | `analytics_hits`, `analytics_daily_stats` | `AnalyticsRecorder`, `AnalyticsReader`, `GeoIpResolver`, `UserAgentParser` | `Modules\Analytics\Filament\AnalyticsFilamentPlugin` |
| **QrCode** | Active (Phase 2) | `qr_codes` | `QrRenderer` | `Modules\QrCode\Filament\QrCodeFilamentPlugin` |
| **BioPage** | Active (Phase 2) | `bio_pages`, `bio_blocks` | — (Actions & Policy) | `Modules\BioPage\Filament\BioPageFilamentPlugin` |

## Planned Modules (Phases 3–7)

| Module | Phase | Primary Responsibilities |
|---|---|---|
| **Domain** (Phase 3 expansion) | 3 | User custom domains, DNS TXT/CNAME verification |
| **Link** (Phase 3 expansion) | 3 | Geo/device targeting rules, rotator, UTMs |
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

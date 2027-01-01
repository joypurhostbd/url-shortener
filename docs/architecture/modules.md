# Module Catalog

All modules reside under `modules/<StudlyName>/` with root PSR-4 namespace `Modules\<StudlyName>\`. Module `composer.json` files are automatically merged by `wikimedia/composer-merge-plugin`.

## Active Modules (12)

| Module | Status | Owned Tables | Public Contracts | Filament Plugin |
|---|---|---|---|---|
| **Core** | Active (Phase 0, 3, 4) | `settings` | `SettingsRepository`, `FeatureManager` | `Modules\Core\Filament\CoreFilamentPlugin` |
| **Domain** | Active (Phase 1, 3) | `domains` | `DomainResolver`, `DnsVerifier` | `Modules\Domain\Filament\DomainFilamentPlugin` |
| **Moderation** | Active (Phase 1) | `blacklist_rules` | `UrlSafetyChecker`, `CaptchaVerifier` | `Modules\Moderation\Filament\ModerationFilamentPlugin` |
| **Link** | Active (Phase 1, 3) | `links`, `link_targeting_rules`, `link_pixels` | `SlugGenerator`, `LinkRepository` | `Modules\Link\Filament\LinkFilamentPlugin` |
| **Analytics** | Active (Phase 2) | `analytics_hits`, `analytics_daily_stats` | `AnalyticsRecorder`, `AnalyticsReader`, `GeoIpResolver`, `UserAgentParser` | `Modules\Analytics\Filament\AnalyticsFilamentPlugin` |
| **QrCode** | Active (Phase 2) | `qr_codes` | `QrRenderer` | `Modules\QrCode\Filament\QrCodeFilamentPlugin` |
| **BioPage** | Active (Phase 2) | `bio_pages`, `bio_blocks` | — (Actions & Policy) | `Modules\BioPage\Filament\BioPageFilamentPlugin` |
| **Team** | Active (Phase 3) | `workspaces`, `workspace_members`, `workspace_invitations` | `WorkspaceContext` | `Modules\Team\Filament\TeamFilamentPlugin` |
| **Pixel** | Active (Phase 3) | `pixels` | `PixelResolver` | `Modules\Pixel\Filament\PixelFilamentPlugin` |
| **Splash** | Active (Phase 3) | `splash_pages` | `SplashResolver`, `MediaPageDetector` | `Modules\Splash\Filament\SplashFilamentPlugin` |
| **Campaign** | Active (Phase 3) | `campaigns`, `campaign_links` | — (Actions & Policy) | `Modules\Campaign\Filament\CampaignFilamentPlugin` |
| **Billing** | Active (Phase 4) | `plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events` | `EntitlementChecker`, `PaymentGateway` | `Modules\Billing\Filament\BillingFilamentPlugin` |

## Planned Modules (Phases 5–7)

| Module | Phase | Primary Responsibilities |
|---|---|---|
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

# Module Catalog

All modules reside under `modules/<StudlyName>/` with root PSR-4 namespace `Modules\<StudlyName>\`. Module `composer.json` files are automatically merged by `wikimedia/composer-merge-plugin`.

## Active Modules (20)

| Module | Status | Owned Tables | Public Contracts | Filament Plugin |
|---|---|---|---|---|
| **Core** | Active (Phase 0, 3–6) | `settings` | `SettingsRepository`, `FeatureManager` | `Modules\Core\Filament\CoreFilamentPlugin` |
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
| **Identity** | Active (Phase 5) | `social_accounts` | `SocialOAuthProvider` | `Modules\Identity\Filament\IdentityFilamentPlugin` |
| **Developer** | Active (Phase 5) | Uses Sanctum `personal_access_tokens` | REST API v1 + OpenAPI 3.1 | `Modules\Developer\Filament\DeveloperFilamentPlugin` |
| **Integration** | Active (Phase 5) | `webhook_endpoints`, `webhook_deliveries`, `slack_installations` | Zapier REST Hooks + Slack + WP Plugin | `Modules\Integration\Filament\IntegrationFilamentPlugin` |
| **AiCopilot** | Active (Phase 5) | `ai_credit_ledgers`, `ai_usage_logs` | `AiTextProvider` | `Modules\AiCopilot\Filament\AiCopilotFilamentPlugin` |
| **Localization** | Active (Phase 6) | `languages`, `translations` | `TranslationManager` | `Modules\Localization\Filament\LocalizationFilamentPlugin` |
| **Appearance** | Active (Phase 6) | `themes`, `ad_slots` | `ThemeResolver` | `Modules\Appearance\Filament\AppearanceFilamentPlugin` |
| **Cms** | Active (Phase 6) | `cms_blog_categories`, `cms_blog_posts`, `cms_pages`, `cms_help_categories`, `cms_help_articles` | — (`SafeMarkdownRenderer`) | `Modules\Cms\Filament\CmsFilamentPlugin` |
| **System** | Active (Phase 7) | `system_update_logs` | `ReleaseVerifier`, `ArchiveExtractor`, `EnvironmentWriter` | `Modules\System\Filament\SystemFilamentPlugin` |

> **All 20 planned modules are now implemented, active, and enforced by `tests/Arch/ArchitectureTest.php`.**

## Filament Auto-Discovery Convention

To register Filament resources, pages, or widgets from any module:
1. Create `modules/<Name>/app/Filament/<Name>FilamentPlugin.php` implementing `Filament\Contracts\Plugin`.
2. Register the module's resources/pages/widgets inside `register(Panel $panel): void`.
3. `App\Filament\Support\ModuleFilamentPluginDiscovery` automatically discovers and attaches it for every enabled module in `modules_statuses.json`.

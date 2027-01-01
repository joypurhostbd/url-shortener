# Core Module (`modules/Core`)

The `Core` module is the shared kernel of the JoypurHost URL Shortener modular monolith. It owns platform-wide runtime settings, feature flags, and shared primitives.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `settings` | Grouped runtime key-value configuration | `group`, `key` (unique pair), `value` (`longText`, JSON or encrypted ciphertext), `is_encrypted` |

## Public Contracts

Other modules and the host application MUST interact with `Core` exclusively via these contracts (never via `Modules\Core\Models\Setting`):

- **`Modules\Core\Contracts\SettingsRepository`**
  - `get(string $key, mixed $default = null): mixed` — dot-notation `"group.key"` lookup, cached per group in Redis with fallback to `config('core.settings.defaults.*')`.
  - `set(string $key, mixed $value, bool $encrypt = false): void` — persists JSON-encoded value (transparently encrypted when `$encrypt = true`) and immediately invalidates the group cache.
  - `forget(string $key): void` — deletes the setting and invalidates the group cache.
  - `group(string $group): array` — returns all settings in a group from cache/DB.
  - `flushGroupCache(string $group): void` — clears cached entries for a group.

- **`Modules\Core\Contracts\FeatureManager`**
  - `enabled(Feature $feature): bool`
  - `enable(Feature $feature): void`
  - `disable(Feature $feature): void`
  - `all(): array<string, bool>`

## Helper Functions

Autoloaded via `modules/Core/composer.json`:
- `settings(?string $key = null, mixed $default = null): mixed`
- `feature_enabled(Feature $feature): bool`

## Feature Enum (`Modules\Core\Enums\Feature`)

| Case | Setting Key | Default |
|---|---|---|
| `Feature::Registration` | `features.registration` | `true` |
| `Feature::AnonymousShortening` | `features.anonymous_shortening` | `true` |
| `Feature::AnonymousHistory` | `features.anonymous_history` | `true` |
| `Feature::PrivateMode` | `features.private_mode` | `false` |
| `Feature::Api` | `features.api` | `true` |
| `Feature::MaintenanceNotice` | `features.maintenance_notice` | `false` |
| `Feature::GeoTargeting` | `features.geo_targeting` | `true` |
| `Feature::DeviceTargeting` | `features.device_targeting` | `true` |
| `Feature::CustomDomains` | `features.custom_domains` | `true` |
| `Feature::SplashPages` | `features.splash_pages` | `true` |
| `Feature::Pixels` | `features.pixels` | `true` |
| `Feature::SaasBilling` | `features.saas_billing` | `true` |
| `Feature::AiCopilot` | `features.ai_copilot` | `true` |
| `Feature::Integrations` | `features.integrations` | `true` |
| `Feature::SocialLogins` | `features.social_logins` | `true` |
| `Feature::Blog` | `features.blog` | `true` |
| `Feature::HelpCenter` | `features.help_center` | `true` |
| `Feature::Advertisements` | `features.advertisements` | `false` |

## Admin Panel Integration

- `Modules\Core\Filament\CoreFilamentPlugin` registers `Modules\Core\Filament\Pages\ManageSettings` (`/admin/settings`).
- Automatically discovered by `App\Filament\Support\ModuleFilamentPluginDiscovery`.

## Tests

- `modules/Core/tests/Feature/SettingsRepositoryTest.php` — typed persistence, cache invalidation, encryption at rest, key validation.
- `modules/Core/tests/Feature/FeatureManagerTest.php` — enum defaults, toggle persistence, helper verification.
- `tests/Feature/Admin/AdminPanelAccessTest.php` — Filament `ManageSettings` Livewire form save & persistence.

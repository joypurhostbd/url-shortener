# Localization Module (`modules/Localization`)

Database-backed Easy Translation manager enabling administrators to create, edit, or delete languages and translation strings with immediate automatic menu display.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `languages` | Active/default locales with LTR/RTL direction | `code` (unique), `name`, `native_name`, `direction` (`ltr`/`rtl`), `is_default`, `is_active` |
| `translations` | Grouped key-value UI translation strings | `language_code`, `group`, `key`, `value` (unique `(language_code, group, key)`) |

## Contracts, Caching & Helpers

- **`Modules\Localization\Contracts\TranslationManager`** (`CachedTranslationManager`, plain-array Redis cache with immediate invalidation on model `saved`/`deleted`):
  - `activeLanguages()`, `defaultLocale()`, `currentDirection()`, `translate()`, `exportJson()`, `importJson()`, `flushCache()`.
- Helper function `t_ui(string $key, ?string $default = null): string` autoloaded via `modules/Localization/composer.json`.
- `ApplyActiveLocale` web middleware applies session/cookie locale automatically; `GET /locale/{code}` switches locale cleanly.
- `LocalizationSeeder` idempotently seeds `en` (English) and `bn` (বাংলা).
- Filament 5 `LocalizationFilamentPlugin`: `LanguageResource` (`/admin/languages`) and `TranslationResource` (`/admin/translations` with Bulk JSON Import).

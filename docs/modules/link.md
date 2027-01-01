# Link Module (`modules/Link`)

Core URL shortening domain, collision-safe Base62 slug generation, Redis-cached redirect engine, password-protected links, anonymous last-10 history, and Livewire 4 / Filament 5 interfaces.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `links` | Shortened URL records | `public_id` (ULID), `domain_id` (FK), `user_id` (nullable FK), `anonymous_token` (SHA-256 hash), `slug`, `original_url`, `title`, `status`, `redirect_type` (301/302), `password_hash`, `expires_at`, `max_clicks`, `clicks_count`, `last_clicked_at`, `deleted_at` |

## Public Contracts, Actions & Events

- **Contracts:** `SlugGenerator`, `LinkRepository` (`CachedEloquentLinkRepository`)
- **Actions (Single Source of Truth):**
  - `CreateShortLinkAction` — shared by authenticated users, anonymous guests, and future Phase 5 API.
  - `UpdateShortLinkAction` — authorized via `LinkPolicy`, validates URL safety, flushes cache.
  - `DeleteShortLinkAction` — authorized via `LinkPolicy`, soft-deletes and flushes cache.
  - `ResolveRedirectAction` — evaluates domain, status, expiry, click limits, and password unlock state.
- **Events:** `LinkCreated`, `LinkClicked` (consumed asynchronously by queued `IncrementLinkClickCount`, ready for Phase 2 `Analytics`).

## Redirect Engine & Security

- Catch-all route `GET /{slug}` is registered last via `RouteServiceProvider::booted()` with strict regex `[A-Za-z0-9][A-Za-z0-9_-]{0,127}` and reserved-slug protection in `modules/Link/config/config.php`.
- Password unlock (`GET/POST /l/{publicId}/unlock`) is rate-limited (`throttle:link-unlock`) and stores unlock state only in the visitor's server-side session.
- Anonymous last-10 history uses an `HttpOnly`, `SameSite=Lax` cookie token whose SHA-256 hash is stored in `links.anonymous_token`.

## UI & Admin Integration

- Livewire 4 components: `link::guest-shortener` (homepage) and `link::link-manager` (`/dashboard`, `/links`).
- Filament 5 plugin: `Modules\Link\Filament\LinkFilamentPlugin` registers `LinkResource` (`/admin/links`).

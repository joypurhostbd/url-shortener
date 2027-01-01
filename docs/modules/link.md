# Link Module (`modules/Link`)

Core URL shortening domain, collision-safe Base62 slug generation, Redis-cached redirect engine, workspace sharing, Geo (Country/State) & Device targeting, UTM/custom parameter merging, Splash/Overlay/Media interstitials, Tracking Pixel injection, password-protected links, and anonymous last-10 history.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `links` | Shortened URL records | `public_id` (ULID), `domain_id` (FK), `user_id`, `workspace_id`, `anonymous_token` (SHA-256), `slug`, `original_url`, `custom_params` (JSON), `title`, `status`, `redirect_type` (301/302), `splash_page_id`, `auto_media_splash`, `password_hash`, `expires_at`, `max_clicks`, `clicks_count`, `last_clicked_at`, `deleted_at` |
| `link_targeting_rules` | Geo & Device routing rules | `link_id` (FK), `rule_type` (`geo`/`device`), `country_code`, `region`, `device_type`, `destination_url`, `priority` |
| `link_pixels` | Attached tracking pixels | `link_id` (FK), `pixel_id` (composite PK) |

## Public Contracts, Services, Actions & Events

- **Contracts:** `SlugGenerator`, `LinkRepository` (`CachedEloquentLinkRepository`, plain-array Redis caching + `findManyByIds` / `forUserOrWorkspace`).
- **Services:**
  - `TargetingEngine` — evaluates Country+State exact match → Country fallback → Device match, gated by `Feature::GeoTargeting` and `Feature::DeviceTargeting`.
  - `UrlParameterMerger` — safely merges UTMs and custom query parameters while preserving existing query strings and `#fragment` anchors.
- **Actions:** `CreateShortLinkAction`, `UpdateShortLinkAction`, `DeleteShortLinkAction`, `ResolveRedirectAction`.
- **Events:** `LinkCreated`, `LinkClicked` (consumed asynchronously by queued `IncrementLinkClickCount` and `Analytics\Listeners\RecordLinkAnalyticsHit`).

## Redirect Engine & Security

- `modules/Link` has `priority: 99` so `GET /{slug}` always registers last after all other modules' single-segment routes.
- `RedirectController` resolves targeting + UTMs, and renders `link::interstitial` whenever a link has an active Splash/Overlay, Auto-Media embed, or attached Tracking Pixels; otherwise returns a direct 301/302 redirect.
- `LinkPolicy` enforces owner OR workspace role (`WorkspacePermission::View`/`Edit`/`Delete`).
- Password unlock (`GET/POST /l/{publicId}/unlock`) is rate-limited (`throttle:link-unlock`).

## UI & Admin Integration

- Livewire 4 components: `link::guest-shortener` (homepage) and `link::link-manager` (`/dashboard`, `/links` — includes custom domain selector, UTM builder, Geo/Device targeting rule, Splash/Overlay & Auto-Media controls, and Pixel multi-select).
- Filament 5 plugin: `Modules\Link\Filament\LinkFilamentPlugin` registers `LinkResource` (`/admin/links`).

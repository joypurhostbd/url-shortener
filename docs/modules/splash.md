# Splash Module (`modules/Splash`)

Manages branded countdown splash pages, 5 CTA overlay types, and privacy-friendly media auto-embed pages for links.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `splash_pages` | Reusable splash & CTA overlay definitions | `public_id` (ULID), `user_id`, `workspace_id`, `name`, `kind` (`splash`/`overlay`), `overlay_type`, `headline`, `message`, `cta_label`, `cta_url`, `countdown_seconds`, `brand_color`, `config` (JSON), `is_active`, `deleted_at` |

## Overlay Presets & Auto-Media Platforms

- **Overlay types (`OverlayType`):** `message`, `coupon`, `contact`, `poll`, `newsletter`.
- **Auto-Media (`DefaultMediaPageDetector`):** `YouTube` (`youtube-nocookie.com/embed/...`), `Vimeo`, `Dailymotion`, `TikTok`, `SoundCloud`, `Spotify`.

## Public Contracts & Security

- **`Modules\Splash\Contracts\SplashResolver`** (`EloquentSplashResolver`): `resolveById(int $id)`, `availableForUser(int $userId, ?int $workspaceId = null)`.
- **`Modules\Splash\Contracts\MediaPageDetector`** (`DefaultMediaPageDetector`): `detect(string $url): ?MediaEmbedData`.
- CTA URLs are verified through `Moderation\Contracts\UrlSafetyChecker` to block SSRF, private IPs, and unsafe schemes.
- Feature flag controlled via `Feature::SplashPages`.

## UI & Admin Integration

- Livewire 4 `SplashManager` (`/splash-pages`), `SplashPagePolicy`.
- Filament 5 `SplashFilamentPlugin` registers `SplashPageResource` at `/admin/splash-pages`.

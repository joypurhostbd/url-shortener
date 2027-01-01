# Pixel Module (`modules/Pixel`)

Manages tracking pixels across 16 advertising and analytics providers with strict provider-specific ID validation and safe snippet rendering (no arbitrary raw JavaScript input).

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `pixels` | User/workspace tracking pixels | `public_id` (ULID), `user_id`, `workspace_id` (nullable), `name`, `provider` (enum), `pixel_id`, `is_active`, `deleted_at` |

## Supported Providers (16)

`Meta / Facebook Pixel`, `Google Analytics 4`, `Google Tag Manager`, `Google Ads`, `X (Twitter) Pixel`, `TikTok Pixel`, `LinkedIn Insight Tag`, `Pinterest Tag`, `Snapchat Pixel`, `Reddit Pixel`, `Quora Pixel`, `Microsoft Bing UET`, `Microsoft Clarity`, `AdRoll Pixel`, `Taboola Pixel`, `Outbrain Pixel`.

## Public Contracts & Security

- **`Modules\Pixel\Contracts\PixelResolver`** (`EloquentPixelResolver`):
  - `resolveActiveByIds(array $pixelIds): list<PixelData>`
  - `availableForUser(int $userId, ?int $workspaceId = null): list<PixelData>`
  - `renderHeadSnippets(array $pixels): string` — delegates to `PixelSnippetRenderer`, using vetted provider templates and `json_encode` / `e()` escaping.
- Every provider defines a strict regex (`PixelProvider::idPattern()`) rejecting XSS or malformed payloads at both write time (`CreatePixelAction`) and render time.
- Feature flag controlled via `Feature::Pixels`.

## UI & Admin Integration

- Livewire 4 `PixelManager` (`/pixels`), `PixelPolicy`.
- Filament 5 `PixelFilamentPlugin` registers `PixelResource` at `/admin/pixels`.

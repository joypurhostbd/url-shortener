# Campaign Module (`modules/Campaign`)

Groups short links into shareable public campaign hubs (`/c/{slug}`), provides sequential round-robin and weighted traffic rotators (`/r/{slug}`), and aggregates analytics via the shared `Analytics` engine.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `campaigns` | Campaign definitions and rotator cursor | `public_id` (ULID), `user_id`, `workspace_id`, `name`, `slug` (unique), `description`, `is_public`, `rotator_enabled`, `rotator_mode` (`sequential`/`weighted`), `rotator_cursor`, `deleted_at` |
| `campaign_links` | Ordered weighted link membership | `campaign_id`, `link_id` (unique pair), `weight`, `sort_order` |

## Architecture & Boundaries

- `Campaign` interacts with `Link` strictly through `Modules\Link\Contracts\LinkRepository` and `Modules\Link\Data\LinkData` (zero cross-module Eloquent model imports).
- `ResolveRotatorAction` filters out inactive, expired, or click-capped links and performs atomic `lockForUpdate()` cursor increments for `RotatorMode::Sequential` or proportional distribution for `RotatorMode::Weighted`.
- `CampaignRotatorController` (`/r/{slug}`) redirects visitors to the selected short link URL so that link-level analytics, pixels, splash pages, and geo/device targeting all execute consistently without code duplication.

## UI, Routes & Admin Integration

- Public routes: `GET /c/{slug}` (`CampaignHubController`), `GET /r/{slug}` (`CampaignRotatorController`).
- Authenticated routes: `/campaigns` (Livewire `CampaignManager`), `/campaigns/{publicId}/analytics` & `/export` (reuses `<livewire:analytics::subject-stats />`).
- Filament 5 `CampaignFilamentPlugin` registers `CampaignResource` at `/admin/campaigns`.

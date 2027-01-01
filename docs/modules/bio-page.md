# BioPage Module (`modules/BioPage`)

Link-in-Bio profile builder with customizable color/gradient themes, 8 modular widget blocks, live mobile preview, and public traffic & outbound click tracking.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `bio_pages` | Bio profile metadata, theme & SEO | `public_id` (ULID), `user_id` (FK), `domain_id` (nullable FK for Phase 3), `slug` (unique), `title`, `bio`, `avatar_path`, `theme` (JSON), `seo_title`, `seo_description`, `is_published`, `views_count`, `last_viewed_at`, `deleted_at` |
| `bio_blocks` | Ordered profile widget blocks | `public_id` (ULID), `bio_page_id` (FK), `type`, `data` (JSON), `sort_order`, `is_active`, `clicks_count` |

## Capabilities

- **8 Block Types (`BioBlockType`):** `link`, `social`, `heading`, `text`, `image`, `video` (safe YouTube/Vimeo embed whitelist), `contact`, `divider`.
- **Theme Engine (`BioThemeData`):** 5 curated presets (`midnight`, `ocean`, `emerald`, `sunset`, `minimal`) plus custom background/gradient, text, button colors, and button shapes (`rounded`, `pill`, `square`).
- **Public Routes:**
  - `GET /@{slug}` — renders published Bio page, increments `views_count`, records `AnalyticsSubjectType::BioPage` hit.
  - `GET /@{slug}/go/{blockPublicId}` — increments block `clicks_count`, records analytics hit, redirects safely.
- **Security:** Every block URL passes through `Modules\Moderation\Contracts\UrlSafetyChecker`; avatar uploads are restricted to raster PNG/JPG/WebP; `BioPagePolicy` enforces strict owner-only editing and analytics access.
- **Admin Integration:** `BioPageFilamentPlugin` registers `BioPageResource` at `/admin/bio-pages`.

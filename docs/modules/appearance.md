# Appearance Module (`modules/Appearance`)

Provides 3 responsive color schemes (`default`, `light`, `dark`), parent-child theme inheritance, an **ADR-0005 Safe Template Editor**, and monetizable Advertisement Slots.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `themes` | System & child themes with safe CSS tokens and snippets | `slug` (unique), `name`, `parent_slug`, `color_scheme`, `is_active`, `is_system`, `tokens` (JSON), `custom_css`, `header_html`, `footer_html` |
| `ad_slots` | Configurable public ad placements | `public_id`, `placement` (unique), `name`, `image_url`, `target_url`, `alt_text`, `html_snippet`, `is_active`, `hide_for_paid_plans`, `impressions_count` |

## ADR-0005 Security Invariants

- **Zero Blade / PHP execution:** `ThemeCssSanitizer` strips `</style>`, `@import`, `expression(`, `javascript:`, `behavior:`, `<?php`, and Blade tags (`{{`, `{!!`, `@php`) and strictly validates whitelisted CSS custom properties.
- **Defense-in-Depth HTML Sanitization:** `SafeHtmlSanitizer` strips `<script>`, `<iframe>`, `<object>`, `<embed>`, `<form>`, `on*=` event attributes, `javascript:` URIs, PHP, and Blade syntax at both write time (`saving`) and read time (`AdSlot::toData()`).
- **Child Theme Inheritance:** `CachedThemeResolver` merges parent theme tokens and CSS underneath child theme overrides automatically so updates never overwrite customizations.
- **Ad-Free Paid Subscribers:** `ThemeResolver::resolveAdSlot()` consults `EntitlementChecker` and hides ad slots with `hide_for_paid_plans = true` for active paid subscribers.
- Filament 5 `AppearanceFilamentPlugin`: `ThemeResource` (`/admin/themes` — Safe Template Editor + Create Child Theme + Activate) and `AdSlotResource` (`/admin/ad-slots`).

# Analytics Module (`modules/Analytics`)

Polymorphic, queued click/scan/view analytics engine shared across Links, QR Codes, Bio Pages, and future Campaigns.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `analytics_hits` | Append-only privacy-safe hit log | `subject_type`, `subject_id`, `owner_user_id`, `visitor_hash` (daily salted HMAC-SHA256), `is_bot`, `country_code`, `region`, `city`, `device_type`, `os_name`, `browser_name`, `referer_host`, `clicked_at` |
| `analytics_daily_stats` | Pre-aggregated daily rollups | `subject_type`, `subject_id`, `stat_date` (unique), `total_hits`, `unique_hits`, `bot_hits` |

## Public Contracts & Reusable UI

- **`Modules\Analytics\Contracts\AnalyticsRecorder`** — `record(TrackHitData $hit): void` (dispatches queued `RecordAnalyticsHitJob`).
- **`Modules\Analytics\Contracts\AnalyticsReader`** — `summary(...)`, `exportRows(...)`, `platformTotals(...)`.
- **`Modules\Analytics\Contracts\GeoIpResolver`** — `MaxMindGeoIpResolver` (reads local GeoLite2-City `.mmdb` configured via `MAXMIND_GEOLITE2_CITY_PATH`; falls back gracefully when absent).
- **`Modules\Analytics\Contracts\UserAgentParser`** — `MatomoUserAgentParser` (`matomo/device-detector`) for offline bot filtering and device/OS/browser detection.
- **`Modules\Analytics\Support\CsvExportResponder`** — RFC-4180 CSV download streamer using `league/csv`.
- **Reusable Livewire Component:** `<livewire:analytics::subject-stats />` powers Link, QR, and Bio analytics pages with zero UI duplication.
- **Filament Widget:** `PlatformTrafficWidget` registered via `AnalyticsFilamentPlugin`.

# QrCode Module (`modules/QrCode`)

Advanced customizable QR code generator supporting 9 payload types, color/shape/logo styling, dynamic scan tracking, and SVG/PNG exports.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `qr_codes` | Saved QR code configurations & scan counters | `public_id` (ULID), `user_id` (FK), `link_id` (nullable), `name`, `type`, `payload` (JSON), `style` (JSON), `logo_path`, `is_dynamic`, `is_public`, `scans_count`, `last_scanned_at`, `deleted_at` |

## Capabilities

- **9 Payload Types (`QrType`):** `url`, `text`, `email`, `sms`, `phone`, `wifi`, `vcard`, `geo`, `event` via `QrPayloadBuilder`.
- **Rendering (`EndroidQrRenderer`):** Uses `endroid/qr-code` v6.4 (GD-native SVG & PNG), foreground/background hex colors, block shapes (`margin`, `enlarge`, `none`), optional bottom label, and validated raster center logo (auto-promoting error correction to `High`).
- **Dynamic QR & Scan Tracking:** Dynamic URL QR codes create a linked short URL and route scans through `GET /q/{publicId}` (`QrScanController`), incrementing `scans_count` and recording an `AnalyticsSubjectType::QrCode` hit before redirecting.
- **Exports & Analytics:** `GET /qr-codes/{publicId}/download/{svg|png}`, `GET /qr-codes/{publicId}/analytics`, and CSV export (policy-enforced via `QrCodePolicy`).
- **Admin Integration:** `QrCodeFilamentPlugin` registers `QrCodeResource` at `/admin/qr-codes`.

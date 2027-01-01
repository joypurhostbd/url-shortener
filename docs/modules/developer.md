# Developer Module (`modules/Developer`)

Provides Sanctum Bearer API key self-service, versioned REST API v1 endpoints, per-plan API entitlement enforcement, and an OpenAPI 3.1 JSON specification.

## Endpoints (`/api/v1`)

| Method & Path | Auth | Behavior |
|---|---|---|
| `GET /api/v1/openapi.json` | Public | OpenAPI 3.1.0 machine-readable specification |
| `GET /api/v1/me` | Sanctum | Authenticated account, workspace, active plan & quotas |
| `GET /api/v1/domains` | Sanctum | Active system and verified user/workspace custom domains |
| `GET /api/v1/links` | Sanctum | List links for user/workspace (`LinkRepository`) |
| `POST /api/v1/links` | Sanctum | Create short link (delegates directly to `CreateShortLinkAction`) |
| `GET /api/v1/links/{publicId}` | Sanctum | Retrieve link (enforces owner/workspace access) |
| `PATCH /api/v1/links/{publicId}` | Sanctum | Update link (delegates to `UpdateShortLinkAction`) |
| `DELETE /api/v1/links/{publicId}` | Sanctum | Delete link (delegates to `DeleteShortLinkAction`) |
| `GET /api/v1/links/{publicId}/stats` | Sanctum | Click analytics summary & breakdowns (`AnalyticsReader`) |

## Security, UI & Admin

- `EnsureApiAccess` middleware enforces `Feature::Api`, `EntitlementChecker::hasFeature(..., PlanFeature::ApiAccess)`, and `throttle:60,1`.
- Customer portal `/developer` (`ApiKeyManager`) creates scoped Sanctum tokens (plain text shown once) and revokes keys.
- Filament 5 `DeveloperFilamentPlugin` registers `ApiTokenResource` at `/admin/api-tokens`.

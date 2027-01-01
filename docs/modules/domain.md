# Domain Module (`modules/Domain`)

Manages system short domains (and prepares the schema for Phase 3 user-owned custom domains) with Redis-cached host resolution.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `domains` | System and custom short domains | `public_id` (ULID), `host` (unique lowercase), `scheme`, `is_system`, `is_default`, `status`, `user_id` (nullable FK), `root_redirect_url`, `not_found_redirect_url`, `verified_at` |

## Public Contracts & DTOs

- **`Modules\Domain\Contracts\DomainResolver`**
  - `resolveByHost(string $host): ?DomainData`
  - `resolveById(int $id): ?DomainData`
  - `defaultDomain(): DomainData`
  - `activeSystemDomains(): array<int, DomainData>`
  - `allActiveHosts(): array<int, string>`
  - `invalidateCache(?string $host = null, ?int $id = null): void`
- **`Modules\Domain\Data\DomainData`** — readonly DTO exposing `isActive()`, `baseUrl()`, `shortUrl(string $slug)`.

## Invariants & Seeding

- Hostnames are normalized to bare lowercase without protocol, port, path, or trailing dot.
- Only one domain may hold `is_default = true` at a time (enforced atomically on save).
- `SystemDomainSeeder` idempotently seeds the initial active system domain dynamically from `config('app.url')`.
- Model `saved` / `deleted` events immediately invalidate Redis cache entries.

## Admin Integration

- `Modules\Domain\Filament\DomainFilamentPlugin` registers `DomainResource` at `/admin/domains`.

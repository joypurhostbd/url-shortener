# Domain Module (`modules/Domain`)

Manages both platform system domains and user/workspace custom domains with DNS TXT/CNAME ownership verification and Redis-cached host resolution.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `domains` | System and custom short domains | `public_id` (ULID), `host` (unique lowercase), `scheme`, `is_system`, `is_default`, `status` (`pending_verification`, `active`, `disabled`), `user_id`, `workspace_id`, `verification_token`, `verification_method` (`txt`/`cname`), `last_checked_at`, `verification_error`, `root_redirect_url`, `not_found_redirect_url`, `verified_at` |

## Public Contracts & DTOs

- **`Modules\Domain\Contracts\DomainResolver`**
  - `resolveByHost(string $host): ?DomainData`
  - `resolveById(int $id): ?DomainData`
  - `defaultDomain(): DomainData`
  - `activeSystemDomains(): array<int, DomainData>`
  - `availableForUser(int $userId, ?int $workspaceId = null): list<DomainData>`
  - `allActiveHosts(): array<int, string>`
  - `invalidateCache(?string $host = null, ?int $id = null): void`
- **`Modules\Domain\Contracts\DnsVerifier`** (`NativeDnsVerifier`) — checks TXT (`_joypurhost-verify.{host}`) and CNAME records against the configured platform target host.
- **`Modules\Domain\Data\DomainData`** — readonly DTO serialized as plain arrays in Redis (Laravel 13 `allowed_classes => false` safe), exposing `isActive()`, `baseUrl()`, `shortUrl(string $slug)`.

## Custom Domain Workflow & Security

- Users add custom domains via `/domains` (`CustomDomainManager` → `AddCustomDomainAction`), governed by `Feature::CustomDomains`.
- Domains start in `pending_verification` with a cryptographically random `jph-verify-*` token and cannot be used for shortening until `VerifyCustomDomainAction` confirms DNS ownership (`DomainPolicy` enforces owner/workspace isolation).
- Only one domain may hold `is_default = true` at a time; `SystemDomainSeeder` seeds the primary domain dynamically from `config('app.url')`.
- Model `saved` / `deleted` events immediately invalidate Redis cache entries.

## Admin Integration

- `Modules\Domain\Filament\DomainFilamentPlugin` registers `DomainResource` at `/admin/domains`.

# Architecture Overview

## 1. Architectural Style: Modular Monolith

JoypurHost URL Shortener is built as a **single-deployment Laravel 13 Modular Monolith** on PHP 8.6.

- **`app/` (Host Shell):** Keeps only application bootstrap, Fortify authentication, base layouts, `User` model, `AdminPanelProvider`, and dynamic module plugin discovery.
- **`modules/Core` (Shared Kernel):** Provides cross-cutting contracts (`SettingsRepository`, `FeatureManager`), platform settings persistence with Redis caching and encryption-at-rest, feature flags, and base primitives shared across domain modules.
- **`modules/<Domain>` (Domain Modules):** Self-contained verticals (`Link`, `Domain`, `Analytics`, `QrCode`, `BioPage`, `Team`, `Campaign`, `Splash`, `Pixel`, `Billing`, `Developer`, `Integration`, `AiCopilot`, `Moderation`, `Cms`, `Localization`, `Appearance`, `System`).

```mermaid
flowchart TD
    subgraph Host["app/ (Host Shell)"]
        AUTH["Auth (Fortify + Livewire 4 + Flux 2)"]
        PANEL["Filament 5 AdminPanelProvider"]
        DISC["ModuleFilamentPluginDiscovery"]
    end
    subgraph Kernel["modules/Core (Shared Kernel)"]
        SET["SettingsRepository (Redis + Encryption)"]
        FLAG["FeatureManager (Feature Enum)"]
    end
    subgraph Domains["Domain Modules (Phases 1-7)"]
        LINK[Link]
        DOM[Domain]
        MOD[Moderation]
        ANA[Analytics]
        QR[QrCode]
        BIO[BioPage]
        TEAM[Team]
        BILL[Billing]
        AI[AiCopilot]
    end
    Host --> Kernel
    DISC --> Domains
    Domains --> Kernel
    LINK -- "Contracts" --> DOM
    LINK -- "Contracts" --> MOD
    LINK -- "Events (Redis Queue)" --> ANA
```

## 2. Module Communication & Boundary Enforcement

1. **Synchronous calls:** Always go through interfaces in `Modules\<Target>\Contracts\` and immutable DTOs in `Modules\<Target>\Data\`, resolved via Laravel's service container.
2. **Asynchronous side effects:** Dispatched as domain events (`LinkCreated`, `LinkClicked`, `QrScanned`, `SubscriptionActivated`) onto Redis queues.
3. **Database isolation:** Each module owns its migrations and Eloquent models. No module or host class may import another module's `Models\` namespace.
4. **Automated enforcement:** `tests/Arch/ArchitectureTest.php` runs in CI on every commit to enforce strict types, boundary isolation, and clean controller responsibilities.

## 3. Redirect Hot-Path Architecture (Phase 1 Target)

The redirect engine (`GET https://{domain}/{slug}`) is optimized for sub-30 ms application latency:
1. Resolve active domain from Redis cache by `Host` header.
2. Resolve link record from Redis cache by `(domain_id, slug)`.
3. Evaluate access & targeting rules (expiry, password, click limit, geo/device targeting, link rotator).
4. Return immediate `301`/`302` (or interstitial HTML if pixels/splash/overlay/media page apply).
5. Dispatch `RecordClick` asynchronously to Redis queue so analytics writes never block visitor redirects.

## 4. Relational Design Principles

- **Internal keys:** Auto-increment `BIGINT` primary/foreign keys for compact B-tree indexes.
- **External identifiers:** ULID `public_id` columns exposed in URLs, APIs, and admin views to prevent ID enumeration.
- **Tenancy:** Workspace-scoped single database (`workspace_id` on tenant-owned tables, resolved server-side from session/Sanctum token; introduced in Phase 3).
- **Financial & metered integrity:** Integer minor units + ISO currency code for money; append-only transactional ledger for AI credits.

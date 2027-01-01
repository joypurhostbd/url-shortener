# ADR-0001: Modular Monolith with nwidart/laravel-modules

- **Date:** 2027-01-01
- **Status:** Accepted

## Context
The platform spans 26 distinct product capabilities (URL shortening, analytics, QR, Bio pages, teams, custom domains, billing, AI Copilot, CMS, localization, themes, installer/updater). Placing all models, controllers, and services into a flat `app/` directory leads to tight coupling and slow maintenance, while splitting into microservices introduces unnecessary network latency (especially fatal for sub-30 ms URL redirects) and operational overhead.

## Decision
Adopt a **Modular Monolith** architecture using `nwidart/laravel-modules` v13 (`modules/<Name>/`, namespace `Modules\<Name>\`) combined with `wikimedia/composer-merge-plugin` for zero-config module autoloading. Enforce module boundaries with Pest Architecture tests (`tests/Arch/ArchitectureTest.php`) and Larastan level 7 scanning both `app/` and `modules/`.

## Consequences
- Single deployable artifact, atomic database transactions across modules when needed, and sub-30 ms in-process redirect resolution.
- Clear domain ownership: every feature phase maps cleanly to 1–3 modules with explicit Contracts, DTOs, and Events.
- Requires discipline to avoid cross-module Eloquent model imports (mitigated by CI architecture tests).

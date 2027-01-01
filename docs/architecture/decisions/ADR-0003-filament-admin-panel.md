# ADR-0003: Filament 5 Admin Panel with Dynamic Module Plugins

- **Date:** 2027-01-01
- **Status:** Accepted

## Context
The platform requires a rich, maintainable administration panel covering settings, feature toggles, users, URLs, domains, moderation, billing, CMS, localization, themes, and system updates — while keeping the customer-facing SaaS UI sleek and lightweight with Blade + Livewire 4 + Flux 2 + Tailwind 4.

## Decision
Use **Filament 5** at `/admin` exclusively for platform administrators (`super-admin` and `admin` roles via `spatie/laravel-permission`). Each module contributes its own Filament resources, pages, and widgets via a `Modules\<Name>\Filament\<Name>FilamentPlugin` class discovered dynamically by `App\Filament\Support\ModuleFilamentPluginDiscovery`.

## Consequences
- Admin code stays colocated inside each owning module (Open-Closed Principle; zero edits to `AdminPanelProvider` when adding new modules).
- Customer dashboard uses Livewire 4 + Flux 2 without Filament overhead, keeping customer UX and admin UX cleanly separated.

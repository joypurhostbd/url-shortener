# Implementation Plan: Phase 3 — Teams, Custom Domains, Campaigns, Targeting, Splash & Pixels

> **Status:** Approved · **Date:** 2027-01-01 · **Phase:** 3 of 7 · **Repo root:** `D:\url-shortener`

---

## 1. Objective

- **User request:** Implement Phase 3 of the JoypurHost URL Shortener SaaS — **Teams & Workspaces**, **User Custom Domains (DNS verification)**, **Campaigns & Link Rotator**, **Geo (Country/State) & Device Targeting**, **Custom Parameters & UTM Builder**, **Splash Pages, CTA Overlays & Media Auto-Pages**, and **Pixel Tracking (15+ providers)** — incrementally extending Phases 0–2 with zero duplicate code, strict Modular Monolith boundaries, SOLID principles, and 100% backward compatibility.
- **Current behavior (Phases 0–2 Verified):** 7 active modules (`Core`, `Analytics`, `Domain`, `Moderation`, `BioPage`, `QrCode`, `Link`) with 86/86 passing Pest + Arch tests, 0 PHPStan Level 7 errors, and 0 Pint violations. Currently all resources are user-scoped only, domains are admin-only, and redirects do not evaluate geo/device targeting, UTMs, splash/overlays, pixels, or campaigns/rotators.
- **Desired behavior (Phase 3):**
  1. **`modules/Team`:** Collaborative workspaces with server-side context switching, email invitations (hashed tokens), and scoped roles (`owner`, `admin`, `editor`, `viewer`), enforced by strict cross-workspace isolation tests.
  2. **`modules/Domain` (Incremental Extension):** Users add their own custom domains, verify ownership via DNS `TXT` or `CNAME` (`DnsVerifier` contract), and shorten links on their verified domains.
  3. **`modules/Pixel`:** 16 ad/analytics tracking pixel providers with strict per-provider ID format validation (zero raw JS XSS), attachable to links (and ready for Bio/Campaigns).
  4. **`modules/Splash`:** Custom Splash pages (countdown + branding), 5 CTA Overlays (`message`, `contact`, `poll`, `newsletter`, `coupon`), and automatic Media Embed Pages (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify).
  5. **`modules/Campaign`:** Group links into Campaigns with public Campaign Hub pages (`/c/{slug}`), aggregated campaign analytics (reusing `modules/Analytics`), and a weighted/sequential **Link Rotator** (`/r/{slug}`).
  6. **`modules/Link` (Incremental Extension):** Country + State Geotargeting & Device Targeting (reusing `Analytics` `GeoIpResolver` & `UserAgentParser` contracts), Custom Parameters & UTM builder, and seamless interstitial rendering when Pixels, Splash, Overlay, or Media Auto-Page are active.

---

## 2. Repository Findings (Verified)

| Item | Finding | Confidence |
|---|---|---|
| Git state | Branch `main`, clean (`a112f37`, 6 commits) | VERIFIED |
| Active modules | `Core [0]`, `Analytics [1]`, `Domain [1]`, `Moderation [2]`, `BioPage [4]`, `QrCode [4]`, `Link [99]` | VERIFIED |
| Reusable hooks | `Analytics` already exposes `GeoIpResolver`, `UserAgentParser`, `AnalyticsRecorder`, `AnalyticsReader`, and `AnalyticsSubjectType::Campaign` | VERIFIED |
| Forward-ready columns | `domains` already has `user_id` and `verified_at` columns from Phase 1 | VERIFIED |
| Cache hardening | Plain-array serialization (`toArray()`/`fromArray()`) is mandatory for all Redis-cached DTOs under Laravel 13 | VERIFIED |

---

## User Review Required

> [!IMPORTANT]
> **Pixel XSS Safety (Zero Raw Script Injection):** Instead of letting users paste raw `<script>` tags into tracking pixels, `modules/Pixel` stores only a **validated provider enum + strict regex-validated Pixel ID** (e.g., numeric Meta Pixel ID, `G-XXXX` for GA4, `GTM-XXXX` for GTM) and renders vetted official embed templates server-side via `PixelSnippetRenderer`.

> [!NOTE]
> **Zero-Downtime Workspace Compatibility:** Adding `workspace_id` as a nullable column on existing tables (`links`, `domains`, `qr_codes`, `bio_pages`) keeps all Phase 0–2 personal records and all 86 existing tests 100% backward compatible. New records created while a workspace is active automatically attach `workspace_id`, resolved strictly server-side from the authenticated session.

> [!NOTE]
> **Public Route Namespaces (Zero Collisions with `/{slug}`):**
> - Public Campaign Hub: `GET /c/{slug}`
> - Campaign Link Rotator: `GET /r/{slug}`
> - Team Invitation Accept: `GET/POST /invitations/{token}`
> - Reserved slugs list in `modules/Link/config/config.php` will include `'c'`, `'r'`, `'campaigns'`, `'domains'`, `'pixels'`, `'splash-pages'`, `'team'`, and `'invitations'`.

---

## 3. Scope

### In Scope (Phase 3)
1. **No new Composer dependencies needed** — uses native PHP `dns_get_record()` (behind injectable `DnsVerifier` contract), existing `Analytics` `GeoIpResolver` + `UserAgentParser` contracts, and existing Livewire 4 + Flux 2 + Filament 5 stack.
2. **`modules/Core` (Additive):** Add `Feature::GeoTargeting`, `Feature::DeviceTargeting`, `Feature::CustomDomains`, `Feature::SplashPages`, `Feature::Pixels` cases so administrators can toggle them globally in `/admin/settings`.
3. **`modules/Team` (New Module, Priority 1):** `workspaces`, `workspace_members`, `workspace_invitations` tables; `WorkspaceRole` & `WorkspacePermission` enums; `WorkspaceContext` contract + server-side session implementation; `InviteMemberAction`, `AcceptInvitationAction`, `RemoveMemberAction`, `CreateWorkspaceAction`; `TeamManager` Livewire UI (`/team`) + sidebar workspace switcher; `TeamFilamentPlugin` + `WorkspaceResource`.
4. **`modules/Domain` (Incremental Extension):** Additive migration (`workspace_id`, `verification_token`, `verification_method`, `last_checked_at`, `verification_error`); `DnsVerifier` contract + `NativeDnsVerifier`; `AddCustomDomainAction`, `VerifyCustomDomainAction`, `DeleteCustomDomainAction`, `DomainPolicy`; Livewire `CustomDomainManager` (`/domains`).
5. **`modules/Pixel` (New Module, Priority 2):** `pixels` table; `PixelProvider` enum (16 providers with strict ID validation regexes); `PixelData` DTO; `PixelResolver` contract + `PixelSnippetRenderer`; `PixelPolicy`; Livewire `PixelManager` (`/pixels`); `PixelFilamentPlugin` + `PixelResource`.
6. **`modules/Splash` (New Module, Priority 2):** `splash_pages` table; `SplashKind` (`splash`/`overlay`) & `OverlayType` (`message`/`contact`/`poll`/`newsletter`/`coupon`) enums; `SplashPageData` & `MediaEmbedData` DTOs; `SplashResolver` & `MediaPageDetector` contracts (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify); `SplashPagePolicy`; Livewire `SplashManager` (`/splash-pages`); `SplashFilamentPlugin` + `SplashPageResource`.
7. **`modules/Campaign` (New Module, Priority 4):** `campaigns` & `campaign_links` tables; `RotatorMode` (`weighted`/`sequential`) enum; `CreateCampaignAction`, `AttachLinkToCampaignAction`, `ResolveRotatorAction`; `CampaignPolicy`; public `CampaignHubController` (`/c/{slug}`), `CampaignRotatorController` (`/r/{slug}`), `CampaignAnalyticsController` (`/campaigns/{publicId}/analytics` & `/export` reusing `modules/Analytics`!); Livewire `CampaignManager` (`/campaigns`); `CampaignFilamentPlugin` + `CampaignResource`.
8. **`modules/Link` (Incremental Extension, Priority 99):**
   - Additive migration: `workspace_id`, `custom_params` JSON, `splash_page_id`, `auto_media_splash` on `links`; new `link_targeting_rules` (`geo` country/state & `device`) and `link_pixels` pivot tables.
   - `TargetingEngine` (evaluates geo country+region → country → device using `Analytics` contracts, gated by `Core` feature flags).
   - `UrlParameterMerger` (merges UTM & custom affiliate query parameters safely without breaking existing query params or URL fragments).
   - Update `ResolveRedirectAction`, `RedirectController`, `LinkData`, `LinkManager` UI (UTM/params, targeting rules, splash/overlay/media, pixel attachment, verified custom domain dropdown).
9. **Tests & Living Docs:**
   - Cross-workspace isolation tests, DNS verification tests (mocked `DnsVerifier`), Campaign & Rotator tests, Geo/Device targeting + UTM merger tests, Splash/Overlay/Media Auto-Page tests, 16-provider Pixel validation & rendering tests, Filament admin tests, and 11-module `ArchitectureTest.php`.
   - Create `docs/modules/{team,pixel,splash,campaign}.md`; update `docs/modules/{domain,link,core}.md`, `roadmap.md`, `progress-log.md`, `modules.md`, `README.md`, and `CHANGELOG.md`.

### Out of Scope (Deferred to Phases 4–7)
- SaaS Billing, plan-level feature quotas (PayPal, bKash, Bank Transfer) — Phase 4.
- REST API v1, Slack, Zapier, WordPress plugin, AI Copilot, Social Logins — Phase 5.
- Blog, Help Center, Language Manager, 3-Scheme Themes + Safe Template Editor — Phase 6.
- Web Installer & Signed 1-Click Updater — Phase 7.

---

## 4. Module Dependency Graph (11 Modules — Strictly Acyclic DAG)

```mermaid
flowchart LR
    CORE["Core [0]"]
    TEAM["Team [1]"] --> CORE
    ANA["Analytics [1]"] --> CORE
    DOM["Domain [1]"] --> CORE
    DOM --> TEAM
    MOD["Moderation [2]"] --> CORE
    MOD --> DOM
    PIX["Pixel [2]"] --> CORE
    PIX --> TEAM
    SPL["Splash [2]"] --> CORE
    SPL --> TEAM
    SPL --> MOD
    CMP["Campaign [4]"] --> CORE
    CMP --> TEAM
    CMP --> ANA
    QR["QrCode [4]"] --> CORE
    BIO["BioPage [4]"] --> CORE
    LINK["Link [99]"] --> CORE
    LINK --> TEAM
    LINK --> DOM
    LINK --> MOD
    LINK --> ANA
    LINK --> PIX
    LINK --> SPL
```

- **Zero circular dependencies.**
- **`Campaign` references `link_id` + fetches link display data via `LinkRepository` contract (`findManyByIds()`), NEVER importing `Modules\Link\Models\Link`!**
- **Every cross-module call goes strictly through `Contracts` & `Data` DTOs**, enforced automatically by `tests/Arch/ArchitectureTest.php`.

---

## 5. Proposed Changes Summary

### 5.1 `modules/Core` (Additive)
- Add `Feature::GeoTargeting`, `Feature::DeviceTargeting`, `Feature::CustomDomains`, `Feature::SplashPages`, `Feature::Pixels` (all default `true`).

### 5.2 `modules/Team` (New)
- Migrations: `workspaces`, `workspace_members`, `workspace_invitations`.
- Contracts: `WorkspaceContext` (`currentFor`, `switchWorkspace`, `memberWorkspaceIds`, `canPerform`).
- Actions: `CreateWorkspaceAction`, `InviteMemberAction`, `AcceptInvitationAction`, `RemoveMemberAction`.
- Livewire: `TeamManager` (`/team`), `WorkspaceSwitcher` (in sidebar).
- Filament: `TeamFilamentPlugin` + `WorkspaceResource` (`/admin/workspaces`).

### 5.3 `modules/Domain` (Extension)
- Migration: add `workspace_id`, `verification_token`, `verification_method`, `last_checked_at`, `verification_error` to `domains`.
- Contract: `DnsVerifier` + `NativeDnsVerifier` (`TXT _joypurhost-verify.<host>` or `CNAME`).
- Actions: `AddCustomDomainAction`, `VerifyCustomDomainAction`, `DeleteCustomDomainAction` + `DomainPolicy`.
- Extend `DomainResolver` with `availableDomainsForUser(int $userId, ?int $workspaceId = null): array<int, DomainData>` (system domains + verified custom domains owned by the user/workspace).
- Livewire: `CustomDomainManager` (`/domains`).

### 5.4 `modules/Pixel` (New)
- Migration: `pixels` (`id`, `public_id`, `user_id`, `workspace_id`, `name`, `provider`, `pixel_id`, `is_active`, timestamps, softDeletes).
- Enum: `PixelProvider` (16 providers: Meta, GA4, GTM, Google Ads, X/Twitter, TikTok, LinkedIn, Pinterest, Snapchat, Reddit, Quora, Bing UET, Microsoft Clarity, AdRoll, Taboola, Outbrain) with per-provider regex validation.
- Contract: `PixelResolver` (`resolveActiveByIds(array $ids): array<int, PixelData>`, `availableForUser(int $userId, ?int $workspaceId): array<int, PixelData>`).
- Service: `PixelSnippetRenderer` (renders safe `<script>` blocks from validated IDs only).
- Livewire: `PixelManager` (`/pixels`); Filament: `PixelFilamentPlugin` + `PixelResource`.

### 5.5 `modules/Splash` (New)
- Migration: `splash_pages` (`id`, `public_id`, `user_id`, `workspace_id`, `name`, `kind`, `overlay_type`, `headline`, `message`, `cta_label`, `cta_url`, `countdown_seconds`, `brand_color`, `banner_path`, `config` JSON, `is_active`, timestamps, softDeletes).
- Contracts: `SplashResolver` (Redis plain-array cached) & `MediaPageDetector` (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify safe embed URLs).
- Livewire: `SplashManager` (`/splash-pages`); Filament: `SplashFilamentPlugin` + `SplashPageResource`.

### 5.6 `modules/Campaign` (New)
- Migrations: `campaigns` & `campaign_links` (`weight`, `sort_order`).
- Actions: `CreateCampaignAction`, `SyncCampaignLinksAction`, `ResolveRotatorAction` (`weighted` & `sequential` with atomic cursor increment).
- Controllers: `CampaignHubController` (`/c/{slug}`), `CampaignRotatorController` (`/r/{slug}`), `CampaignAnalyticsController` (`/campaigns/{publicId}/analytics` & `/export`).
- Livewire: `CampaignManager` (`/campaigns`); Filament: `CampaignFilamentPlugin` + `CampaignResource`.

### 5.7 `modules/Link` (Extension)
- Migration: add `workspace_id`, `custom_params` JSON, `splash_page_id`, `auto_media_splash` to `links`; create `link_targeting_rules` and `link_pixels`.
- Services:
  - `TargetingEngine`: matches `(country_code + region)` → `(country_code)` → `(device_type)` in deterministic priority order, respecting `Feature::GeoTargeting` & `Feature::DeviceTargeting`.
  - `UrlParameterMerger`: appends UTM + custom query parameters cleanly, preserving existing query strings and `#fragment`.
- Update `LinkRepository` (add `findManyByIds`, `forUserOrWorkspace`), `CreateShortLinkAction` / `UpdateShortLinkAction` (save UTMs, custom params, targeting rules, splash page, auto media splash, pixels, workspace_id, validate targeting URLs via `UrlSafetyChecker`), `ResolveRedirectAction` & `RedirectController` (interstitial rendering when pixels/splash/overlay/media page apply).
- Update `LinkManager` Livewire UI with clean collapsible "Advanced Options" (UTMs & custom params, Geo/Device targeting rules, Splash/Overlay & Auto Media page, Tracking Pixels).

---

## 6. Security & Data Integrity

- **Tenant / Workspace Isolation:** `WorkspaceContext` derives the active workspace strictly from the authenticated user's server-side session verified against `workspace_members`. `LinkPolicy`, `DomainPolicy`, `PixelPolicy`, `SplashPagePolicy`, and `CampaignPolicy` verify either personal ownership (`user_id === $user->id`) OR verified membership + role permission in the resource's `workspace_id`. Non-members receive `403`.
- **Pixel & Overlay XSS Prevention:** Zero raw JS/HTML accepted for pixels or overlays; pixel IDs validated strictly per provider regex; overlay CTA URLs validated through `UrlSafetyChecker`; media embeds strictly whitelisted.
- **DNS Verification Safety:** Hostname normalized & validated before DNS lookup; custom domains cannot hijack existing active domains (unique `host` index); `DomainResolver::resolveByHost()` serves ONLY `DomainStatus::Active` (verified) domains.
- **Invitation Token Privacy:** Only `hash('sha256', $token)` is stored in `workspace_invitations.token_hash`; invitations expire automatically after 7 days.
- **Redis Cache Safety:** Every cached DTO (`DomainData`, `LinkData`, `SplashPageData`) uses plain scalar arrays (`toArray()`/`fromArray()`), 100% immune to Laravel 13 `allowed_classes => false`.

---

## 7. Verification Plan

### Automated Checks

| Check | Command | Expected Evidence | Required |
|---|---|---|---|
| Modules | `php artisan module:list` | 11 modules enabled (`Core`, `Team`, `Analytics`, `Domain`, `Moderation`, `Pixel`, `Splash`, `Campaign`, `BioPage`, `QrCode`, `Link [99]`) | Yes |
| Migrations | `php artisan migrate:fresh --seed` | All migrations + seeders pass on MariaDB 12.3.2 | Yes |
| Style | `composer lint:check` | 0 Pint violations | Yes |
| Static Analysis | `composer analyse` | Larastan **Level 7** — 0 errors across `app/` and all 11 modules | Yes |
| Test Suite | `php artisan test` | All existing 86 tests + new Phase 3 tests pass | Yes |
| Assets | `npm run build` | Vite Plus build succeeds | Yes |

### New Phase 3 Test Coverage
1. **`modules/Team/tests/Feature/TeamWorkspaceTest.php`**: workspace creation, member invitations (hashed token, expiry, acceptance), role permissions (`owner`/`admin`/`editor`/`viewer`), workspace switching (`403` for non-member), cross-workspace isolation on links.
2. **`modules/Domain/tests/Feature/CustomDomainVerificationTest.php`**: user adds custom domain (`pending_verification`), mocked `DnsVerifier` fails then passes TXT/CNAME verification (`active`), verified custom domain available for shortening, cross-user `403` isolation.
3. **`modules/Pixel/tests/Feature/PixelTrackingTest.php`**: all 16 providers ID regex validation (accepts valid, rejects XSS/invalid), safe snippet rendering, cross-user `403` isolation, interstitial fires attached pixel on link visit.
4. **`modules/Splash/tests/Feature/SplashAndMediaTest.php`**: splash page & 5 CTA overlays CRUD, media auto-page detection (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify), interstitial renders splash/overlay/media embed with destination link.
5. **`modules/Campaign/tests/Feature/CampaignAndRotatorTest.php`**: campaign CRUD, link attachment, public `/c/{slug}` hub page + analytics recording, `/r/{slug}` sequential & weighted rotation, cross-user `403` isolation.
6. **`modules/Link/tests/Feature/TargetingAndUtmTest.php`**: Country + State geo targeting, Country fallback, Device targeting (`Mobile`/`Desktop`), feature-flag disable bypass (`Feature::GeoTargeting`/`DeviceTargeting`), UTM & custom parameter merging preserving existing query strings & `#fragment`.
7. **`tests/Feature/Admin/Phase3AdminResourcesTest.php`**: `/admin/workspaces`, `/admin/pixels`, `/admin/splash-pages`, `/admin/campaigns` (`200` admin / `403` regular user).
8. **`tests/Arch/ArchitectureTest.php`**: cross-module `Models` isolation across all 11 modules and `App`.

### Live Browser Verification
- Verify public Campaign Hub (`/c/{slug}`), Splash/Media interstitial page, and Link Rotator (`/r/{slug}`) render cleanly on `http://url-shortener.test` against real MariaDB + Redis with zero console/asset errors.

---

## 8. Acceptance Criteria

- [ ] 11 modules enabled with zero circular dependencies and passing Pest Architecture boundary tests across all 11 modules.
- [ ] Teams/Workspaces support invitations, roles, server-side workspace switching, and tested cross-workspace isolation.
- [ ] User Custom Domains verify via TXT/CNAME (`DnsVerifier`) and work seamlessly in link creation and redirect resolution.
- [ ] Pixel Tracking supports 16 validated providers with zero raw JS injection and fires cleanly via redirect interstitial.
- [ ] Splash Pages, 5 CTA Overlays, and Media Auto-Pages (YouTube, Vimeo, Dailymotion, TikTok, SoundCloud, Spotify) render cleanly on redirect interstitials.
- [ ] Campaigns expose public `/c/{slug}` hub pages, aggregated analytics, and weighted/sequential `/r/{slug}` Link Rotator.
- [ ] Geo (Country + State) & Device targeting and Custom Params / UTM merging work accurately and respect admin feature flags.
- [ ] `composer lint:check`, `composer analyse` (Level 7), `php artisan test`, and `npm run build` all pass with 0 errors.
- [ ] Living documentation updated and committed with verified Conventional Commits.

---

## 9. Approval

- **Plan status:** Approved
- **Approved scope:** Phase 3 (§3–§5)
- **Approval evidence:** User approved implementation_plan.md artifact on 2027-01-01.

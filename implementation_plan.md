# Implementation Plan: Phase 4 — SaaS Billing, Quotas, Invoices & Payment Gateways (PayPal, bKash Tokenized, Bank Transfer)

## 1. Objective
- **User request:** Build Phase 4 of the JoypurHost URL Shortener internal SaaS on PHP 8.6 + Laravel 13 modular monolith: SaaS Plans, feature/quota enforcement across existing modules, immutable Invoices, PayPal REST v2 checkout, bKash Tokenized checkout, Bank Transfer with manual admin approval, verified idempotent webhooks, customer pricing/billing portal, and Filament 5 billing administration — preserving strict module boundaries, zero duplicate code, zero hardcoding, and full backward compatibility with Phases 0–3.
- **Current behavior:** Phases 0–3 are verified and committed (`11` enabled modules, `102/102` Pest + Arch tests passing, Larastan Level 7 with `0` errors). Currently there are no subscription plans, payment gateways, invoices, or plan-level quota/feature limits enforced on Links, QR Codes, Bio Pages, Custom Domains, Campaigns, Pixels, Splash Pages, or Teams.
- **Desired behavior:**
  1. Administrators define flexible SaaS plans (e.g., Free, Pro, Business) in Filament 5 (`/admin/plans`) with integer minor-unit pricing, monthly/yearly cycles, configurable resource quotas, and per-plan feature entitlements.
  2. Users view public pricing (`/pricing`), manage their active plan and live quota usage (`/billing`), upgrade via **PayPal**, **bKash (Tokenized Checkout)**, or **Bank Transfer** (reference + optional receipt upload), and download/print immutable invoices (`/billing/invoices/{publicId}`).
  3. Bank Transfer submissions remain `pending_approval` until an administrator approves or rejects them in Filament (`/admin/payment-transactions`); approval atomically marks the invoice `paid` and activates/extends the subscription with an audit trail (`approved_by_user_id`, `approved_at`).
  4. Inbound PayPal and bKash webhooks verify provider signatures (fail-closed) and process events idempotently via `billing_webhook_events` + `DB::transaction()` + `lockForUpdate()`.
  5. Existing resource creation Actions (`Link`, `QrCode`, `BioPage`, `Domain`, `Campaign`, `Pixel`, `Splash`, `Team`) enforce plan quotas & feature entitlements cleanly via a single shared `Modules\Billing\Contracts\EntitlementChecker` contract with zero cross-module model imports and zero regression to existing Phases 0–3 tests.

---

## 2. Repository Findings
- **Application/framework versions (Verified):**
  - PHP `8.6.1` (Herd 2.4.1), Laravel `13.49.0`, Livewire `4.4.14`, Flux `2.22`, Filament `5.12.7`, `nwidart/laravel-modules` `13.7.0`, `predis/predis` `3.9.0`, Pest `5.5` + Arch `5.0`, Larastan `3.16` (Level 7), Pint `1.33`.
- **Relevant architecture (Verified):**
  - `11` enabled modules (`Core [0]`, `Analytics [1]`, `Domain [1]`, `Team [1]`, `Moderation [2]`, `Pixel [2]`, `Splash [2]`, `BioPage [4]`, `Campaign [4]`, `QrCode [4]`, `Link [99]`).
  - `App\Filament\Support\ModuleFilamentPluginDiscovery` auto-discovers `Modules\{Name}\Filament\{Name}FilamentPlugin`.
  - `bootstrap/app.php` configures global web middleware (`EnsureRegistrationEnabled`) and JSON exception rendering for `api/*`. Webhook routes under `webhooks/billing/*` will be explicitly excluded from CSRF verification via `validateCsrfTokens(except: ['webhooks/billing/*'])`.
  - `modules/Link/config/config.php` defines `reserved_slugs`; needs `'billing'`, `'pricing'`, `'invoices'`, `'webhooks'` added so user slugs cannot shadow Phase 4 routes.
  - `modules/Core/app/Enums/Feature.php` manages platform-wide toggles (`Core\Contracts\SettingsRepository` supports `is_encrypted = true` for gateway secrets).
  - `composer.json` already ships Laravel's native `Illuminate\Support\Facades\Http` (Guzzle), so PayPal REST v2 and bKash Tokenized APIs require **zero** speculative third-party SDK packages.
- **Existing instructions:** Global rules (`~/.gemini/AGENTS.md`, `~/.gemini/config/AGENTS.md`) and repo rules (`D:\url-shortener\AGENTS.md`) inspected.
- **Working-tree state (Verified):** Branch `main`, completely clean after commits `d5824dc` and `72e9a4a`.
- **Facts / assumptions / unknowns:**
  - **Fact:** Stripe is intentionally excluded for now per user preference; `PaymentGateway` interface remains open for future gateways (Stripe/SSLCommerz) without modifying checkout or webhook orchestration.
  - **Fact:** Local environment has no live PayPal/bKash merchant sandbox credentials configured yet; all gateway HTTP calls will be tested deterministically with `Http::fake()`, and live credentials are entered dynamically via `/admin/billing-settings` (encrypted at rest) or `.env`.
  - **Assumption:** Default currency is configurable (`BDT` default for Bangladesh / JoypurHost, with `USD` supported per plan/gateway; PayPal supports USD/supported ISO currencies while bKash operates in BDT).

---

## 3. Scope

### In scope
- New **`modules/Billing`** (`priority: 1` so all resource modules can depend on its `EntitlementChecker` contract without circular dependencies):
  - Database schema: `plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events`.
  - Exact integer minor-unit money abstraction (`MoneyData`), backed enums (`BillingCycle`, `SubscriptionStatus`, `InvoiceStatus`, `PaymentStatus`, `PaymentGatewayDriver`, `PlanQuota`, `PlanFeature`).
  - Public contracts: `EntitlementChecker`, `PaymentGateway`, `BillingSettings`.
  - Services: `PlanEntitlementChecker`, `PaymentGatewayManager`, `InvoiceNumberGenerator`, `PayPalGateway`, `BkashGateway`, `BankTransferGateway`.
  - Single-source-of-truth Actions: `StartCheckoutAction`, `CompletePaymentAction`, `ApproveBankTransferAction`, `RejectBankTransferAction`, `CancelSubscriptionAction`, `ProcessWebhookAction`.
  - Events: `SubscriptionActivated`, `InvoicePaid`, `BankTransferSubmitted`.
  - Seeders: `BillingPlanSeeder` (idempotent Free / Pro / Business starter plans wired into `DatabaseSeeder`).
  - Public & Customer routes/UI: `GET /pricing`, `GET /billing` (Livewire `BillingManager`), `GET /billing/invoices/{publicId}` (printable HTML invoice), `GET /billing/callback/{gateway}`, `POST /webhooks/billing/{gateway}` (CSRF-exempt, signature-verified, rate-limited).
  - Filament 5 Admin (`BillingFilamentPlugin`): `PlanResource` (`/admin/plans`), `SubscriptionResource` (`/admin/subscriptions`), `InvoiceResource` (`/admin/invoices`), `PaymentTransactionResource` (`/admin/payment-transactions` with Approve/Reject Bank Transfer actions + receipt download), and `ManageBillingSettings` (`/admin/billing-settings`).
- Incremental extensions to existing modules:
  - `modules/Core`: add `Feature::SaasBilling` toggle (enabled by default).
  - `bootstrap/app.php`: exempt `webhooks/billing/*` from CSRF verification.
  - `modules/Link/config/config.php`: reserve `billing`, `pricing`, `invoices`, `webhooks`.
  - Wire `EntitlementChecker` cleanly into `CreateShortLinkAction`, `CreateQrCodeAction`, `CreateBioPageAction`, `AddCustomDomainAction`, `CreateCampaignAction`, `CreatePixelAction`, `CreateSplashPageAction`, and `InviteMemberAction` (and `TargetingEngine` for plan-level Geo/Device checks where applicable), preserving graceful unlimited behavior when no plans are seeded or for `super-admin`/`admin`.
  - `resources/views/layouts/app/sidebar.blade.php`: add `Billing & Plans` navigation item.
- Tests & Living Documentation:
  - Feature tests for Plans/Quotas/Entitlements, PayPal checkout & webhook signature verification + idempotency, bKash Tokenized checkout & callback execution, Bank Transfer submit/approve/reject audit flow, Invoice immutability & access control, Filament `/admin/*` Phase 4 resources, and 12-module `tests/Arch/ArchitectureTest.php`.
  - Update `docs/modules/billing.md`, `docs/modules/core.md`, `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md`, `docs/progress-log.md`, `CHANGELOG.md`, and `walkthrough.md`.

### Out of scope
- Stripe / SSLCommerz gateway implementations (reserved for future addition via `PaymentGateway` interface).
- Phase 5 features (REST API v1, Slack/Zapier/WordPress, AI Copilot credits consumption, Social Logins).
- PDF binary rendering packages (printable HTML/CSS invoice with browser Print-to-PDF avoids heavy Chrome/Dompdf dependencies; can be enhanced later if requested).
- Live merchant credential setup or production payment execution.

---

## 4. Proposed Changes

| Step | File/module | Proposed change | Reason | Risk |
|---|---|---|---|---|
| 1 | `modules/Core/app/Enums/Feature.php` | Add `Feature::SaasBilling` enum case | Allow admin to enable/disable SaaS plan billing globally | Low |
| 2 | `bootstrap/app.php`, `modules/Link/config/config.php` | Exclude `webhooks/billing/*` from CSRF; reserve `billing`, `pricing`, `invoices`, `webhooks` slugs | Enable signed server-to-server webhooks; prevent slug collisions | Low |
| 3 | `modules/Billing/` (scaffold, config, migrations, seeders) | Create 5 billing tables (`plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events`) & `BillingPlanSeeder` | Normalized, integer-money relational billing schema | Medium (financial schema; must be exact) |
| 4 | `modules/Billing/` (Enums, Data, Contracts, Models, Policies) | Implement `MoneyData`, enums, `EntitlementChecker`, `PaymentGateway`, Eloquent models, `InvoicePolicy`, `SubscriptionPolicy` | Clean SOLID contracts & immutable invoice/transaction modeling | Low |
| 5 | `modules/Billing/` (Gateways & Actions) | Implement `PayPalGateway`, `BkashGateway`, `BankTransferGateway`, `PaymentGatewayManager`, `PlanEntitlementChecker`, `InvoiceNumberGenerator`, checkout/approval/webhook Actions | Zero duplicate checkout/activation logic; atomic idempotent payment state machine | Medium (signature & idempotency invariants) |
| 6 | `modules/Billing/` (Controllers, Livewire, Blade, Filament) | Build `/pricing`, `/billing`, `/billing/invoices/{publicId}`, callback & webhook controllers, and Filament 5 `BillingFilamentPlugin` + 4 Resources + `ManageBillingSettings` | Full customer self-service and admin payment operations | Low |
| 7 | `modules/{Link,QrCode,BioPage,Domain,Campaign,Pixel,Splash,Team}` & `sidebar.blade.php` | Inject `EntitlementChecker` into resource creation Actions; add `Billing & Plans` nav link | Enforce plan quotas and feature flags consistently across all modules | Medium (must not break existing 102 tests) |
| 8 | `database/seeders/DatabaseSeeder.php`, `modules_statuses.json` | Register `Billing` module (`priority: 1`) and `BillingPlanSeeder` | Auto-discover module and seed default plans idempotently | Low |
| 9 | `modules/Billing/tests/Feature/*`, `tests/Feature/Admin/Phase4AdminResourcesTest.php`, `tests/Arch/ArchitectureTest.php` | Add comprehensive Phase 4 feature tests and expand Arch tests to 12 modules | Independent verification of billing, webhooks, quotas, and boundaries | Low |
| 10 | `docs/*`, `CHANGELOG.md` | Document `Billing` module, update roadmap, progress log, and changelog | Maintain living documentation per `AGENTS.md` | Low |

---

## 5. Design and Compatibility
- **Design choice and rationale:**
  - **Integer minor-unit money (`MoneyData`):** Eliminates binary floating-point rounding bugs in BDT/USD totals, tax calculations, and gateway payload verification.
  - **Strategy pattern (`PaymentGateway` + `PaymentGatewayManager`):** Keeps PayPal, bKash, and Bank Transfer cleanly isolated; `StartCheckoutAction` and `CompletePaymentAction` remain gateway-agnostic with zero duplicate activation code.
  - **Push-count quota contract (`EntitlementChecker::assertWithinQuota($userId, $workspaceId, $quota, $currentCount)`):** Preserves strict modular monolith boundaries (`Billing` NEVER imports models from `Link`, `QrCode`, `BioPage`, `Domain`, `Campaign`, `Pixel`, `Splash`, or `Team`).
  - **Native Laravel `Http` client:** Avoids brittle or PHP 8.6-incompatible third-party payment SDKs; makes `Http::fake()` testing 100% deterministic.
- **Alternatives considered:**
  - *Laravel Cashier (Stripe):* Rejected because user explicitly chose PayPal + bKash + Bank Transfer (excluding Stripe for now), and Cashier couples tightly to Stripe schemas.
  - *Direct `Billing` queries into other modules' tables for usage counts:* Rejected because it violates modular monolith boundaries and breaks `ArchitectureTest`.
- **API/interface compatibility:** All existing Phase 0–3 routes, DTOs, Livewire components, and Filament resources remain backward-compatible. When `BillingPlanSeeder` has not been run (isolated unit/feature tests) or when a user holds an admin role (`super-admin`/`admin`), `PlanEntitlementChecker` permits creation gracefully so zero existing tests break.
- **Dependencies/configuration:** Zero new Composer packages required. Gateway credentials (`paypal_*`, `bkash_*`, bank transfer instructions, default currency, tax bps) are read dynamically from encrypted `Core\Contracts\SettingsRepository` with `.env` fallbacks in `modules/Billing/config/config.php`.

---

## 6. Security and Data Integrity
- **Authorization / validation / privacy:**
  - `InvoicePolicy` and `SubscriptionPolicy` enforce strict owner/workspace isolation (403 for cross-user access); private bank transfer receipts are stored on the `local` (non-public) disk and streamed only via authorized admin/owner controllers (validated MIME `jpeg,png,pdf`, max `5MB`).
  - Bank Transfer Approve/Reject actions are strictly gated to Filament admin panel roles (`super-admin`, `admin`).
  - Never trust client-supplied prices, currencies, plan totals, or payment statuses — amounts are always recomputed server-side from the `Plan` record, and gateway capture/webhook amounts & currencies are cross-checked against the `PaymentTransaction` before marking `succeeded`.
- **Concurrency / idempotency / transactions:**
  - `CompletePaymentAction` and `ApproveBankTransferAction` run inside `DB::transaction()` with `PaymentTransaction::lockForUpdate()` and `Invoice::lockForUpdate()`.
  - `billing_webhook_events` enforces a unique `(gateway, event_id)` index to guarantee idempotent replay handling.
  - `payment_transactions` enforces unique `idempotency_key` and unique `(gateway, gateway_reference)`.
  - `InvoiceNumberGenerator` uses transactional locking so sequential numbers (`JPH-YYYY-NNNNNN`) never collide under concurrency.
- **Webhook security:**
  - `PayPalGateway::verifyWebhookSignature()` verifies `PAYPAL-TRANSMISSION-ID`, `PAYPAL-TRANSMISSION-TIME`, `PAYPAL-CERT-URL`, `PAYPAL-AUTH-ALGO`, `PAYPAL-TRANSMISSION-SIG` via PayPal's `verify-webhook-signature` API (fail-closed if headers or webhook ID are missing or verification returns anything other than `SUCCESS`).
  - `BkashGateway::verifyWebhookSignature()` verifies configured HMAC-SHA256 webhook secret (`X-Bkash-Signature` / signed header) using `hash_equals()` and validates payment status server-side via bKash Query Payment API before activation (fail-closed).
- **Secrets & logging:** Gateway client secrets, bKash app secret/password, and webhook secrets are stored with `is_encrypted = true` in `Core` settings and never logged or returned in API/Livewire state.

---

## 7. Database and Operations
- **Migration/backfill:** Single additive migration `2027_01_01_080000_create_billing_tables.php` creating 5 new tables (`plans`, `subscriptions`, `invoices`, `payment_transactions`, `billing_webhook_events`). Zero destructive edits to existing tables.
- **Deployment order:** Run `php artisan migrate`, `php artisan db:seed --class="Modules\\Billing\\Database\\Seeders\\BillingDatabaseSeeder"`, `composer dump-autoload`, `npm run build`, and clear config/route/view caches.
- **Backup and recovery:** Standard MariaDB backup prior to production deploy; `down()` cleanly drops the 5 new tables in reverse FK order (local dev rollback only; never run `down()` against live financial data).
- **Production impact:** Local development only (`D:\url-shortener`); no production operations will be executed without separate explicit authorization.

---

## 8. Implementation Sequence
1. Update `modules/Core/app/Enums/Feature.php`, `bootstrap/app.php`, and `modules/Link/config/config.php`.
2. Scaffold `modules/Billing` (`priority: 1`), config, migration (`create_billing_tables`), enums, DTOs (`MoneyData`, `CheckoutRequestData`, `CheckoutSessionData`, `PaymentVerificationData`, `WebhookVerificationResult`), contracts (`EntitlementChecker`, `PaymentGateway`), models, policies, and `BillingPlanSeeder`.
3. Implement `InvoiceNumberGenerator`, `PlanEntitlementChecker`, `PayPalGateway`, `BkashGateway`, `BankTransferGateway`, `PaymentGatewayManager`, and all 6 billing Actions + Events.
4. Implement HTTP controllers (`PricingController`, `InvoiceController`, `PaymentCallbackController`, `BillingWebhookController`), Livewire `BillingManager` + Blade views, and Filament 5 `BillingFilamentPlugin` (`PlanResource`, `SubscriptionResource`, `InvoiceResource`, `PaymentTransactionResource`, `ManageBillingSettings`).
5. Wire `EntitlementChecker` into `Link`, `QrCode`, `BioPage`, `Domain`, `Campaign`, `Pixel`, `Splash`, and `Team` creation Actions; update `sidebar.blade.php`, `DatabaseSeeder.php`, and `modules_statuses.json`.
6. Run `composer dump-autoload` and verify 12 modules via `php artisan module:list`.
7. Write Phase 4 feature tests (Plans/Quotas, PayPal, bKash, Bank Transfer Approval/Rejection, Invoices, Webhooks, Admin Resources) and expand `tests/Arch/ArchitectureTest.php` to 12 modules.
8. Run full automated verification (Migrate/Seed, Pint, Larastan Level 7, Vite build, Pest suite) and live browser E2E on `http://url-shortener.test` (`/pricing` and invoice/admin checks).
9. Update living documentation (`docs/modules/billing.md`, `docs/modules/core.md`, `docs/README.md`, `docs/architecture/modules.md`, `docs/roadmap.md`, `docs/progress-log.md`, `CHANGELOG.md`, `walkthrough.md`) and create local Conventional Commits.

---

## 9. Verification Plan

| Check | Command/procedure | Expected evidence | Required? |
|---|---|---|---|
| Module discovery | `composer dump-autoload; php artisan module:list` | 12 enabled modules (`Billing [1]`, `Link [99]`) | Yes |
| Migrations & seeders | `php artisan migrate:fresh --seed --no-interaction` | 22 migrations + 5 seeders pass on MariaDB 12.3.2 | Yes |
| Code style | `vendor\bin\pint --test` | Passed (`0` violations) | Yes |
| Static analysis | `vendor\bin\phpstan analyse --memory-limit=1G` | Passed at **Level 7** (`0` errors across `app/` & 12 modules) | Yes |
| Automated tests | `php artisan test` | All 102 existing + all new Phase 4 & 12-module Arch tests pass | Yes |
| Frontend build | `npm run build` | Clean Vite Plus bundle | Yes |
| Live browser E2E | Browser subagent on `http://url-shortener.test/pricing` | HTTP 200, seeded Free/Pro/Business plans rendered with monthly/yearly toggle, 0 console/asset errors | Yes |

---

## 10. Acceptance Criteria
- [ ] `modules/Billing` is enabled (`priority: 1`) with 5 normalized tables using integer minor-unit money (`MoneyData`) and zero float financial arithmetic.
- [ ] `BillingPlanSeeder` idempotently seeds Free, Pro, and Business plans with configurable quotas and feature flags.
- [ ] `EntitlementChecker` enforces quotas (`max_links`, `max_qr_codes`, `max_bio_pages`, `max_custom_domains`, `max_campaigns`, `max_pixels`, `max_splash_pages`, `max_team_members`) and plan features cleanly across all resource modules without breaking any of the 102 existing tests.
- [ ] PayPal REST v2 checkout initiation, capture, amount/currency verification, and fail-closed webhook signature + idempotency pass automated tests with `Http::fake()`.
- [ ] bKash Tokenized checkout token grant, payment create, payment execute, callback handling, and idempotent webhook verification pass automated tests with `Http::fake()`.
- [ ] Bank Transfer checkout stores private receipt safely (`pending_approval`), blocks non-admin approval, and Admin Approve/Reject in Filament atomically activates subscription & marks invoice `paid` (or records rejection reason) with audit trail.
- [ ] Customer `/pricing`, `/billing`, `/billing/invoices/{publicId}` and Filament `/admin/plans`, `/admin/subscriptions`, `/admin/invoices`, `/admin/payment-transactions`, `/admin/billing-settings` enforce strict RBAC and ownership isolation.
- [ ] Zero cross-module Eloquent model imports across all 12 modules verified by `tests/Arch/ArchitectureTest.php`.
- [ ] Pint (`0` violations), Larastan Level 7 (`0` errors), full Pest suite (100% pass), Vite build, live browser E2E, and living docs updates all pass.

---

## 11. Risks, Blockers, and Open Questions
- **Live gateway credentials:** Real PayPal / bKash sandbox credentials are not stored in the repository; integration will be verified with deterministic `Http::fake()` fixtures matching official PayPal Orders v2 and bKash Tokenized v1.2.0-beta API schemas, and credentials remain 100% configurable via `/admin/billing-settings` or `.env`.
- **Currency pairing:** bKash natively settles in `BDT`, while PayPal typically settles in `USD` (or supported currencies). Each `Plan` will support configurable `currency` and optional `price_usd_minor` / gateway currency mapping so JoypurHost can accept both BDT (bKash / Bank Transfer) and USD (PayPal) seamlessly without hardcoded conversion rates.

---

## 12. Approval
- **Plan status:** Approved
- **Approved scope:** Phase 4 — SaaS Billing (`modules/Billing`), Plans & Quotas, PayPal, bKash Tokenized, Bank Transfer (manual approval), Invoices, Verified Idempotent Webhooks, Customer & Filament Admin UI, 12-module Arch tests, and Living Documentation.
- **Approval evidence:** Explicitly approved by user (Sizar Babu) on 2027-01-01.

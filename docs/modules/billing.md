# Billing Module (`modules/Billing`)

Implements SaaS subscription plans, resource quota and feature entitlements across all modules, immutable invoices, pluggable payment gateways (**PayPal REST v2**, **bKash Tokenized**, and **Manual Bank Transfer** with admin approval), and verified idempotent webhooks.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `plans` | SaaS tiers, integer minor-unit prices, quotas & features | `public_id`, `slug`, `name`, `currency`, `price_monthly_minor`, `price_yearly_minor`, `price_monthly_usd_minor`, `price_yearly_usd_minor`, `trial_days`, `is_default`, `is_featured`, `is_active`, `limits` (JSON), `features` (JSON) |
| `subscriptions` | Active/historical user & workspace subscriptions | `public_id`, `user_id`, `workspace_id`, `plan_id`, `billing_cycle`, `status`, `gateway`, `gateway_subscription_id`, `starts_at`, `ends_at`, `canceled_at` |
| `invoices` | Immutable billing invoices with sequential numbering | `public_id`, `invoice_number` (`JPH-YYYY-NNNNNN`), `user_id`, `workspace_id`, `subscription_id`, `plan_id`, `currency`, `subtotal_minor`, `tax_minor`, `total_minor`, `status`, `gateway`, `paid_at`, `billing_snapshot` (JSON) |
| `payment_transactions` | Idempotent payment attempts & Bank Transfer review queue | `public_id`, `invoice_id`, `user_id`, `gateway`, `status`, `currency`, `amount_minor`, `idempotency_key` (unique), `gateway_reference`, `bank_reference`, `receipt_path` (private disk), `approved_by_user_id`, `approved_at`, `rejected_reason` |
| `billing_webhook_events` | Deduplicated inbound provider webhook log | `gateway`, `event_id` (unique pair), `event_type`, `status`, `payload`, `error_message`, `processed_at` |

## Architecture & Contracts

- **Integer Minor-Unit Money (`MoneyData`):** Zero floating-point financial arithmetic. Exact integer half-up basis-point tax calculation (`percentageBps()`).
- **`Modules\Billing\Contracts\EntitlementChecker`** (`PlanEntitlementChecker`, module `priority: 1`):
  - Enforces `PlanQuota` (`max_links`, `max_qr_codes`, `max_bio_pages`, `max_custom_domains`, `max_campaigns`, `max_pixels`, `max_splash_pages`, `max_team_members`, `monthly_ai_credits`) and `PlanFeature` across all resource modules without cross-module Eloquent model imports.
  - Controlled globally by `Feature::SaasBilling`; administrators (`super-admin`/`admin`) bypass quota ceilings.
- **`Modules\Billing\Contracts\PaymentGateway`** (`PaymentGatewayManager` Strategy registry):
  - `PayPalGateway`: OAuth2 token caching, Orders v2 create/capture, fail-closed `verify-webhook-signature` verification.
  - `BkashGateway`: Tokenized Checkout v1.2.0-beta token grant/create/execute, fail-closed HMAC-SHA256 `X-Bkash-Signature` verification.
  - `BankTransferGateway`: Offline bank reference + private receipt upload (`local` disk), awaiting admin Approve/Reject (`ApproveBankTransferAction` / `RejectBankTransferAction`) with `DB::transaction()` + `lockForUpdate()`.
  - Extensible for future gateways (Stripe, SSLCommerz) without modifying checkout or webhook orchestration.

## Routes, UI & Admin Integration

- Public pricing: `GET /pricing` (monthly/yearly toggle, plan comparison).
- Customer billing: `GET /billing` (Livewire `BillingManager`), `GET /billing/invoices/{publicId}` (printable HTML invoice), `GET /billing/receipts/{publicId}` (authorized private receipt download), `GET /billing/callback/{gateway}`.
- Webhooks (CSRF-exempt in `bootstrap/app.php`, rate-limited): `POST /webhooks/billing/{gateway}`.
- Filament 5 `BillingFilamentPlugin`: `PlanResource` (`/admin/plans`), `SubscriptionResource` (`/admin/subscriptions`), `InvoiceResource` (`/admin/invoices`), `PaymentTransactionResource` (`/admin/payment-transactions` with Approve/Reject actions), and `ManageBillingSettings` (`/admin/billing-settings` with encrypted gateway secrets).

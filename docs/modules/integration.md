# Integration Module (`modules/Integration`) & WordPress Plugin

Connects JoypurHost URL Shortener to Slack, Zapier, custom outgoing webhooks, and WordPress sites.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `webhook_endpoints` | Custom and Zapier REST Hook subscriptions | `public_id`, `user_id`, `workspace_id`, `name`, `url`, `secret_encrypted`, `events` (JSON), `source` (`custom`/`zapier`), `is_active`, `failure_count`, `last_triggered_at` |
| `webhook_deliveries` | Delivery audit log with latency & HTTP status | `webhook_endpoint_id`, `event_name`, `payload`, `response_status`, `response_body`, `succeeded`, `duration_ms`, `delivered_at` |
| `slack_installations` | Linked Slack workspaces for `/shorten` | `public_id`, `user_id`, `workspace_id`, `slack_team_id` (unique), `team_name`, `default_domain_id`, `is_active` |

## Capabilities & Security

- **Slack Slash Commands (`POST /webhooks/integrations/slack/command`, CSRF-exempt):** Fail-closed verification of `X-Slack-Signature` (`v0=HMAC-SHA256`) and 5-minute replay window (`X-Slack-Request-Timestamp`), delegating shortening directly to `CreateShortLinkAction`.
- **Zapier REST Hooks & Outgoing Webhooks:**
  - `/api/v1/hooks`, `/api/v1/hooks/subscribe`, `/api/v1/hooks/{publicId}` (Sanctum authenticated).
  - Event listeners (`DispatchLinkCreatedWebhooks`, `DispatchLinkClickedWebhooks`) enqueue `DeliverWebhookJob` signing payloads with `X-JoypurHost-Signature: sha256=...`.
  - Target URLs are validated through `Moderation\Contracts\UrlSafetyChecker` both at registration and at delivery time to block SSRF.
- **WordPress Companion Plugin (`integrations/wordpress/joypurhost-shortener/`):** Dynamic Settings page (Base URL, Sanctum API Token, Auto-Shorten on Publish toggle) + `[jph_shortlink]` shortcode calling `/api/v1/links`.
- **UI & Admin:** Livewire `/integrations` (`IntegrationManager`); Filament `IntegrationFilamentPlugin` (`/admin/webhook-endpoints`, `/admin/integration-settings`).

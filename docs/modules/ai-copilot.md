# AI Copilot Module (`modules/AiCopilot`)

Multi-provider AI assistant supporting **OpenAI**, **Google Gemini**, and **Anthropic Claude** for short-link slug generation, Bio Profile copywriting, and Click Analytics insights — strictly metered with monthly credits, per-feature costs, and rate limits.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `ai_credit_ledgers` | Monthly per-user credit usage ledger | `user_id`, `workspace_id`, `period_ym` (`YYYY-MM`, unique with `user_id`), `credits_used`, `credits_limit` |
| `ai_usage_logs` | Audited AI request log | `public_id`, `user_id`, `feature`, `provider`, `model`, `credits_cost`, `prompt_summary`, `response_json`, `duration_ms`, `created_at` |

## Architecture & Metering Safety

- Strategy contract `Modules\AiCopilot\Contracts\AiTextProvider` (`OpenAiProvider`, `GeminiProvider`, `ClaudeProvider`) managed by `AiProviderManager`.
- `AiCreditMeter` enforces `Feature::AiCopilot`, `EntitlementChecker::assertFeatureEnabled(..., PlanFeature::AiCopilot)`, per-minute `RateLimiter`, and atomic `DB::transaction()` + `lockForUpdate()` credit reservation against `PlanQuota::MonthlyAiCredits`.
- If an upstream AI provider fails (HTTP error/timeout), reserved credits are automatically refunded in a locked transaction.
- **Actions:** `GenerateSlugSuggestionsAction` (default 1 credit), `GenerateBioDraftAction` (default 3 credits), `GenerateClickInsightsAction` (default 2 credits, consumes `AnalyticsReader` & `LinkRepository` contracts).
- **UI & Admin:** Customer workspace at `/ai-copilot` (`AiCopilotWorkspace`); Filament `AiCopilotFilamentPlugin` (`/admin/ai-usage-logs`, `/admin/ai-settings` with encrypted API keys).

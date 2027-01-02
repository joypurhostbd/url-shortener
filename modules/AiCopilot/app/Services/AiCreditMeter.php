<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\AiCopilot\Data\AiCompletionData;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Models\AiCreditLedger;
use Modules\AiCopilot\Models\AiUsageLog;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;

final class AiCreditMeter
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly SettingsRepository $settings,
        private readonly EntitlementChecker $entitlements,
        private readonly AiProviderManager $providers,
    ) {}

    public function featureCost(AiFeature $feature): int
    {
        return max(1, (int) $this->settings->get(
            'ai.cost_'.$feature->value,
            config('ai-copilot.costs.'.$feature->value, $feature->defaultCost()),
        ));
    }

    public function monthlyLimitFor(User $user, ?int $workspaceId = null): int
    {
        if ($user->hasAnyRole(RoleName::adminPanelRoles())) {
            return max(1, (int) config('ai-copilot.admin_monthly_credits', 100000));
        }

        $planLimit = $this->entitlements->quotaLimit($user->id, $workspaceId, PlanQuota::MonthlyAiCredits);

        return $planLimit ?? (int) config('ai-copilot.default_monthly_credits', 25);
    }

    /**
     * @return array{used: int, limit: int, remaining: int, period: string}
     */
    public function balanceFor(User $user, ?int $workspaceId = null): array
    {
        $period = now()->format('Y-m');
        $limit = $this->monthlyLimitFor($user, $workspaceId);
        $ledger = AiCreditLedger::query()
            ->where('user_id', $user->id)
            ->where('period_ym', $period)
            ->first();

        $used = $ledger instanceof AiCreditLedger ? $ledger->credits_used : 0;

        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
            'period' => $period,
        ];
    }

    /**
     * Atomically reserve monthly credits, enforce per-minute rate limits, call the AI provider,
     * log usage, and automatically refund reserved credits if the upstream provider fails.
     *
     * @return array{completion: AiCompletionData, log: AiUsageLog}
     */
    public function executeMetered(
        User $user,
        AiFeature $feature,
        string $systemPrompt,
        string $userPrompt,
        string $promptSummary,
        ?AiProviderDriver $preferredProvider = null,
        ?int $workspaceId = null,
    ): array {
        if (! $this->features->enabled(Feature::AiCopilot)) {
            throw ValidationException::withMessages(['ai' => 'AI Copilot is currently disabled by the administrator.']);
        }

        $this->entitlements->assertFeatureEnabled($user->id, $workspaceId, PlanFeature::AiCopilot);

        $rateLimit = max(1, (int) $this->settings->get('ai.rate_limit_per_minute', config('ai-copilot.rate_limit_per_minute', 10)));
        $rateKey = 'ai-copilot:user:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, $rateLimit)) {
            $seconds = RateLimiter::availableIn($rateKey);
            throw ValidationException::withMessages([
                'ai' => "AI Copilot rate limit reached. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        $provider = $this->providers->resolve($preferredProvider);
        $cost = $this->featureCost($feature);
        $limit = $this->monthlyLimitFor($user, $workspaceId);
        $period = now()->format('Y-m');

        // Atomically reserve credits before calling upstream API
        $ledgerId = DB::transaction(static function () use ($user, $workspaceId, $period, $limit, $cost): int {
            $ledger = AiCreditLedger::query()
                ->where('user_id', $user->id)
                ->where('period_ym', $period)
                ->lockForUpdate()
                ->first();

            if (! $ledger instanceof AiCreditLedger) {
                $ledger = AiCreditLedger::query()->create([
                    'user_id' => $user->id,
                    'workspace_id' => $workspaceId,
                    'period_ym' => $period,
                    'credits_used' => 0,
                    'credits_limit' => $limit,
                ]);
            } else {
                $ledger->credits_limit = $limit;
            }

            if (($ledger->credits_used + $cost) > $limit) {
                throw ValidationException::withMessages([
                    'ai' => "Insufficient AI credits ({$ledger->credits_used}/{$limit} used this month; this action requires {$cost} credits). Upgrade your plan to get more monthly credits.",
                ]);
            }

            $ledger->credits_used += $cost;
            $ledger->save();

            return $ledger->id;
        });

        RateLimiter::hit($rateKey, 60);

        try {
            $completion = $provider->complete($systemPrompt, $userPrompt);
        } catch (\Throwable $e) {
            // Refund reserved credits if upstream AI provider call failed
            DB::transaction(static function () use ($ledgerId, $cost): void {
                $ledger = AiCreditLedger::query()->whereKey($ledgerId)->lockForUpdate()->first();
                if ($ledger instanceof AiCreditLedger) {
                    $ledger->credits_used = max(0, $ledger->credits_used - $cost);
                    $ledger->save();
                }
            });

            throw $e;
        }

        $log = AiUsageLog::query()->create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'feature' => $feature,
            'provider' => $completion->provider,
            'model' => $completion->model,
            'credits_cost' => $cost,
            'prompt_summary' => substr(trim($promptSummary), 0, 255),
            'response_json' => ['content' => $completion->content],
            'duration_ms' => $completion->durationMs,
            'created_at' => now(),
        ]);

        return ['completion' => $completion, 'log' => $log];
    }
}

<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\AiCopilot\Actions\GenerateBioDraftAction;
use Modules\AiCopilot\Actions\GenerateClickInsightsAction;
use Modules\AiCopilot\Actions\GenerateSlugSuggestionsAction;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Models\AiCreditLedger;
use Modules\AiCopilot\Models\AiUsageLog;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Models\Plan;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(SystemDomainSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('generates slugs (OpenAI), bio drafts (Gemini), and click insights (Claude), enforces credits, and refunds on failure', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('ai.openai_api_key', 'sk-test-openai', encrypt: true);
    $settings->set('ai.gemini_api_key', 'gem-test-key', encrypt: true);
    $settings->set('ai.claude_api_key', 'ant-test-key', encrypt: true);

    // Tighten Free plan monthly AI credits to 6 (slug=1, bio=3, insights=2 -> total 6)
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $limits = $freePlan->limits ?? [];
    $limits[PlanQuota::MonthlyAiCredits->value] = 6;
    $freePlan->update(['limits' => $limits]);

    $user = User::factory()->create();
    $user->assignRole(RoleName::User->value);

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => "nvme-vps\ncloud-bd\nfast-hosting\njph-deal\nssd-launch"]]]], 200)
            ->push(['error' => 'upstream down'], 500),
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'JoypurHost Cloud — Blazing-fast NVMe VPS & Tier-3 Colocation in Bangladesh.']]]]],
        ], 200),
        'https://api.anthropic.com/v1/messages' => Http::response([
            'content' => [['text' => '- Strong mobile traffic from Dhaka.\n- Optimize CTA above the fold.']],
        ], 200),
    ]);

    // 1. Slug suggestions via OpenAI (cost 1 -> used 1/6)
    $slugs = app(GenerateSlugSuggestionsAction::class)->execute($user, 'https://joypurhost.com/vps', 'NVMe offer', AiProviderDriver::OpenAi);
    expect($slugs['slugs'])->toContain('nvme-vps')
        ->and($slugs['credits_cost'])->toBe(1);

    // 2. Bio copy via Gemini (cost 3 -> used 4/6)
    $bio = app(GenerateBioDraftAction::class)->execute($user, 'JoypurHost', 'Cloud VPS', AiProviderDriver::Gemini);
    expect($bio['content'])->toContain('JoypurHost Cloud')
        ->and($bio['credits_cost'])->toBe(3);

    // 3. Click insights via Claude (cost 2 -> used 6/6)
    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData('https://joypurhost.com', $user->id, customSlug: 'ai-stats'));
    $insights = app(GenerateClickInsightsAction::class)->execute($user, $link->publicId, 30, AiProviderDriver::Claude);
    expect($insights['insights'])->toContain('Dhaka')
        ->and($insights['credits_cost'])->toBe(2);

    expect(AiUsageLog::query()->where('user_id', $user->id)->count())->toBe(3);

    // 4. Exhausted monthly credits (6/6) blocks next request
    expect(fn () => app(GenerateSlugSuggestionsAction::class)->execute($user, 'https://joypurhost.com/next', null, AiProviderDriver::OpenAi))
        ->toThrow(ValidationException::class);

    // 5. Upstream HTTP 500 refunds reserved credits automatically
    $limits[PlanQuota::MonthlyAiCredits->value] = 10;
    $freePlan->update(['limits' => $limits]);

    expect(fn () => app(GenerateSlugSuggestionsAction::class)->execute($user, 'https://joypurhost.com/fail', null, AiProviderDriver::OpenAi))
        ->toThrow(RuntimeException::class);

    $ledger = AiCreditLedger::query()->where('user_id', $user->id)->firstOrFail();
    expect($ledger->credits_used)->toBe(6);

    $this->actingAs($user)->get('/ai-copilot')->assertOk()->assertSee('AI Copilot');
});

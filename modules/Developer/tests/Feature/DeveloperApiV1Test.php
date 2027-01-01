<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(SystemDomainSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('serves OpenAPI 3.1 spec, enforces plan API access, and performs full Sanctum REST API v1 CRUD', function (): void {
    $this->getJson('/api/v1/openapi.json')
        ->assertOk()
        ->assertJsonPath('openapi', '3.1.0');

    // Free plan user blocked from API v1
    $freeUser = User::factory()->create();
    $freeUser->assignRole(RoleName::User->value);
    $freeToken = $freeUser->createToken('Free CLI')->plainTextToken;

    $this->withToken($freeToken)
        ->getJson('/api/v1/me')
        ->assertForbidden();

    app('auth')->forgetGuards();

    // Pro plan user gets full API v1 access
    $proUser = User::factory()->create();
    $proUser->assignRole(RoleName::User->value);
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    Subscription::query()->create([
        'user_id' => $proUser->id,
        'plan_id' => $proPlan->id,
        'billing_cycle' => BillingCycle::Monthly,
        'status' => SubscriptionStatus::Active,
        'gateway' => 'bank_transfer',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);

    $token = $proUser->createToken('WordPress Integration')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.plan.slug', 'pro');

    $this->withToken($token)
        ->getJson('/api/v1/domains')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Create short link via API v1
    $created = $this->withToken($token)
        ->postJson('/api/v1/links', [
            'url' => 'https://example.org/api-landing',
            'custom_slug' => 'api-demo-1',
            'title' => 'API Demo Link',
            'custom_params' => ['utm_source' => 'api'],
        ])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'api-demo-1');

    $publicId = (string) $created->json('data.public_id');

    // Show, list, stats, update, and delete
    $this->withToken($token)->getJson('/api/v1/links')->assertOk()->assertJsonCount(1, 'data');
    $this->withToken($token)->getJson("/api/v1/links/{$publicId}")->assertOk()->assertJsonPath('data.title', 'API Demo Link');
    $this->withToken($token)->getJson("/api/v1/links/{$publicId}/stats")->assertOk()->assertJsonPath('data.total_clicks', 0);

    $this->withToken($token)
        ->patchJson("/api/v1/links/{$publicId}", ['title' => 'Updated Via API'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Updated Via API');

    // Cross-user API isolation check
    $otherPro = User::factory()->create();
    $otherPro->assignRole(RoleName::User->value);
    Subscription::query()->create([
        'user_id' => $otherPro->id,
        'plan_id' => $proPlan->id,
        'billing_cycle' => BillingCycle::Monthly,
        'status' => SubscriptionStatus::Active,
        'gateway' => 'bank_transfer',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);
    $otherToken = $otherPro->createToken('Other')->plainTextToken;

    app('auth')->forgetGuards();
    $this->withToken($otherToken)->getJson("/api/v1/links/{$publicId}")->assertForbidden();

    // Delete link
    app('auth')->forgetGuards();
    $this->withToken($token)->deleteJson("/api/v1/links/{$publicId}")->assertOk()->assertJsonPath('deleted', true);

    // Developer portal UI renders 200
    $this->actingAs($proUser)->get('/developer')->assertOk()->assertSee('Developer REST API v1');
});

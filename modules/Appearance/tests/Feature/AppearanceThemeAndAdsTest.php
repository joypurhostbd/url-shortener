<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Modules\Appearance\Contracts\ThemeResolver;
use Modules\Appearance\Database\Seeders\AppearanceSeeder;
use Modules\Appearance\Enums\ColorScheme;
use Modules\Appearance\Models\AdSlot;
use Modules\Appearance\Models\Theme;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(SystemDomainSeeder::class);
    $this->seed(BillingPlanSeeder::class);
    $this->seed(AppearanceSeeder::class);
});

it('enforces ADR-0005 CSS and HTML sanitization and inherits child theme tokens', function (): void {
    $child = Theme::query()->create([
        'slug' => 'joypurhost-custom-child',
        'name' => 'JoypurHost Custom Child',
        'parent_slug' => 'joypurhost-default',
        'color_scheme' => ColorScheme::Dark,
        'is_active' => true,
        'tokens' => [
            'brand_primary' => '#FF5500',
            'malicious' => 'red; }</style><script>alert(1)</script>',
        ],
        'custom_css' => "body { color: #111; } </style><script>alert(1)</script> @import url('https://evil.test'); <?php echo 1; ?>",
        'header_html' => '<p onclick="alert(1)">Promo Banner</p><script>evil()</script>{{ $secret }}<?php die(); ?>',
        'footer_html' => '<a href="javascript:alert(1)">Bad</a><strong>Safe Footer</strong>',
    ]);

    expect($child->custom_css)->not->toContain('<script>')
        ->and($child->custom_css)->not->toContain('</style>')
        ->and($child->custom_css)->not->toContain('@import')
        ->and($child->custom_css)->not->toContain('<?php')
        ->and($child->header_html)->toContain('Promo Banner')
        ->and($child->header_html)->not->toContain('<script>')
        ->and($child->header_html)->not->toContain('onclick')
        ->and($child->header_html)->not->toContain('<?php')
        ->and($child->footer_html)->not->toContain('javascript:')
        ->and($child->footer_html)->toContain('Safe Footer');

    $resolver = app(ThemeResolver::class);
    $active = $resolver->activeTheme();

    // Child overrides brand_primary while inheriting parent brand_secondary & accent_color
    expect($active->tokens['brand_primary'])->toBe('#FF5500')
        ->and($active->tokens['brand_secondary'])->toBe('#0EA5E9')
        ->and($active->tokens['accent_color'])->toBe('#10B981');

    // Scheme switcher toggles dark/light cleanly
    $this->get('/theme-scheme/dark')->assertRedirect('/');
    $this->withSession(['jph_color_scheme' => 'dark'])
        ->get('/')
        ->assertOk()
        ->assertSee('class="dark"', false)
        ->assertSee('--jph-brand-primary: #FF5500', false);
});

it('renders ad slots for guests/free users and hides them for paid subscribers', function (): void {
    app(FeatureManager::class)->enable(Feature::Advertisements);

    AdSlot::query()->where('placement', 'home_top')->update([
        'is_active' => true,
        'hide_for_paid_plans' => true,
        'html_snippet' => '<p>Sponsor Ad Banner</p><script>alert(1)</script>',
    ]);

    $resolver = app(ThemeResolver::class);
    $resolver->flushCache();

    // Guest sees sanitized ad
    $guestSlot = $resolver->resolveAdSlot('home_top', null);
    expect($guestSlot)->not->toBeNull()
        ->and($guestSlot?->htmlSnippet)->toContain('Sponsor Ad Banner')
        ->and($guestSlot?->htmlSnippet)->not->toContain('<script>');

    // Paid Pro subscriber sees ad-free experience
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

    expect($resolver->resolveAdSlot('home_top', $proUser))->toBeNull();
});

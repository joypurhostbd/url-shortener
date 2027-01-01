<?php

use Modules\Cms\Database\Seeders\CmsDefaultSeeder;
use Modules\Cms\Enums\ContentStatus;
use Modules\Cms\Models\BlogPost;
use Modules\Cms\Models\HelpArticle;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

beforeEach(function (): void {
    $this->seed(CmsDefaultSeeder::class);
});

it('serves blog, custom pages, and searchable help center while stripping unsafe HTML/XSS', function (): void {
    // Blog listing, category, and single post
    $this->get('/blog')->assertOk()->assertSee('Introducing JoypurHost URL Shortener');
    $this->get('/blog/category/product-updates')->assertOk()->assertSee('Product Updates');
    $this->get('/blog/introducing-joypurhost-url-shortener')->assertOk()->assertSee('Built for Speed');

    // XSS in markdown is stripped
    BlogPost::query()->create([
        'slug' => 'xss-test-post',
        'title' => 'Security Test Post',
        'content_markdown' => "Hello **World**\n\n<script>alert('xss')</script>\n[bad](javascript:alert(1))",
        'status' => ContentStatus::Published,
        'published_at' => now(),
    ]);

    $this->get('/blog/xss-test-post')
        ->assertOk()
        ->assertSee('<strong>World</strong>', false)
        ->assertDontSee('<script>', false)
        ->assertDontSee('javascript:alert', false);

    // Custom page renders
    $this->get('/pages/privacy-policy')->assertOk()->assertSee('Privacy Policy');

    // Help Center index, search, article view, and helpfulness vote
    $this->get('/help')->assertOk()->assertSee('How do I connect and verify my custom domain?');
    $this->get('/help?q=bKash')->assertOk()->assertSee('Which payment gateways are supported');
    $this->get('/help/how-to-verify-custom-domain')->assertOk();

    $this->post('/help/how-to-verify-custom-domain/feedback', ['helpful' => 'yes'])
        ->assertRedirect('/help/how-to-verify-custom-domain');

    expect(HelpArticle::query()->where('slug', 'how-to-verify-custom-domain')->value('helpful_yes'))->toBe(1);

    // Disabling Blog feature flag hides /blog with 404
    app(FeatureManager::class)->disable(Feature::Blog);
    $this->get('/blog')->assertNotFound();
});

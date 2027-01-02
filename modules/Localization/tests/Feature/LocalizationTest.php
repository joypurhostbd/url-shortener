<?php

use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Localization\Contracts\TranslationManager;
use Modules\Localization\Database\Seeders\LocalizationSeeder;
use Modules\Localization\Models\Language;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
    $this->seed(LocalizationSeeder::class);
});

it('manages database languages, JSON import/export, automatic menu display, and locale switching', function (): void {
    $manager = app(TranslationManager::class);

    // Seeded en + bn appear on homepage switcher
    $this->get('/')
        ->assertOk()
        ->assertSee('English')
        ->assertSee('বাংলা');

    // Add a new RTL language (Arabic) and import translations via JSON
    Language::query()->create([
        'code' => 'ar',
        'name' => 'Arabic',
        'native_name' => 'العربية',
        'direction' => 'rtl',
        'is_default' => false,
        'is_active' => true,
    ]);

    $imported = $manager->importJson('ar', [
        'hero_title' => 'اختصر روابطك بسهولة',
    ]);
    expect($imported)->toBe(1);
    expect($manager->exportJson('ar'))->toHaveKey('hero_title', 'اختصر روابطك بسهولة');

    // Switch locale to Arabic and verify translated string + dir="rtl"
    $this->get('/locale/ar')->assertRedirect('/');

    $this->withSession(['jph_locale' => 'ar'])
        ->get('/')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('اختصر روابطك بسهولة');

    // Unknown locale returns 404
    $this->get('/locale/xx-invalid')->assertNotFound();
});

it('serves unified database translations through Laravel native __() helper as a single source of truth', function (): void {
    $this->withSession(['jph_locale' => 'bn'])
        ->get('/')
        ->assertOk()
        ->assertSee('একটি লম্বা URL পেস্ট করুন')
        ->assertSee('লিংক শর্ট করুন');

    $this->withSession(['jph_locale' => 'bn'])
        ->get('/pricing')
        ->assertOk()
        ->assertSee('সহজ ও স্বচ্ছ প্ল্যানসমূহ')
        ->assertSee('বাৎসরিক (২ মাস সাশ্রয়)');

    $this->withSession(['jph_locale' => 'bn'])
        ->get('/login')
        ->assertOk()
        ->assertSee('আপনার অ্যাকাউন্টে লগইন করুন')
        ->assertSee('ইমেইল ঠিকানা');
});

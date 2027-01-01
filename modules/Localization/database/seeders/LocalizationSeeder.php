<?php

declare(strict_types=1);

namespace Modules\Localization\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Localization\Models\Language;
use Modules\Localization\Models\Translation;

final class LocalizationSeeder extends Seeder
{
    public function run(): void
    {
        Language::query()->updateOrCreate(
            ['code' => 'en'],
            [
                'name' => 'English',
                'native_name' => 'English',
                'direction' => 'ltr',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        Language::query()->updateOrCreate(
            ['code' => 'bn'],
            [
                'name' => 'Bengali',
                'native_name' => 'বাংলা',
                'direction' => 'ltr',
                'is_default' => false,
                'is_active' => true,
            ],
        );

        $strings = [
            'en' => [
                'hero_badge' => 'JoypurHost Infrastructure · Fast & Secure Short Links',
                'hero_title' => 'Shorten, protect, and manage every link',
                'hero_subtitle' => 'Create clean short links with custom aliases, password protection, expiration rules, and enterprise-grade moderation.',
                'nav_pricing' => 'Pricing',
                'nav_blog' => 'Blog',
                'nav_help' => 'Help Center',
                'nav_login' => 'Log in',
                'nav_get_started' => 'Get Started',
                'nav_dashboard' => 'Dashboard',
            ],
            'bn' => [
                'hero_badge' => 'জয়পুরহোস্ট ইনফ্রাস্ট্রাকচার · দ্রুত ও নিরাপদ শর্ট লিংক',
                'hero_title' => 'প্রতিটি লিংক শর্ট, সুরক্ষিত ও সহজে পরিচালনা করুন',
                'hero_subtitle' => 'কাস্টম এলিয়াস, পাসওয়ার্ড সুরক্ষা, অ্যানালিটিক্স, QR কোড এবং Bio পেজসহ আধুনিক URL Shortener।',
                'nav_pricing' => 'প্রাইসিং',
                'nav_blog' => 'ব্লগ',
                'nav_help' => 'হেল্প সেন্টার',
                'nav_login' => 'লগইন',
                'nav_get_started' => 'শুরু করুন',
                'nav_dashboard' => 'ড্যাশবোর্ড',
            ],
        ];

        foreach ($strings as $langCode => $pairs) {
            foreach ($pairs as $key => $value) {
                Translation::query()->updateOrCreate(
                    ['language_code' => $langCode, 'group' => 'ui', 'key' => $key],
                    ['value' => $value],
                );
            }
        }
    }
}

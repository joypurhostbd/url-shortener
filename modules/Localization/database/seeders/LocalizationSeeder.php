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

        // 1. Named UI group keys (used by t_ui())
        $uiStrings = [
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

        // 2. Unified '*' group keys (used automatically by Laravel's native __() everywhere)
        $globalStrings = [
            'bn' => [
                // Guest Shortener & Homepage
                'Paste a long URL' => 'একটি লম্বা URL পেস্ট করুন',
                'Shorten URL' => 'লিংক শর্ট করুন',
                'Shortening...' => 'শর্ট হচ্ছে...',
                'Domain' => 'ডোমেইন',
                'Custom Alias (optional)' => 'কাস্টম এলিয়াস (ঐচ্ছিক)',
                'Your Short Link is Ready' => 'আপনার শর্ট লিংক প্রস্তুত',
                'Copy Link' => 'লিংক কপি করুন',
                'Copied!' => 'কপি হয়েছে!',
                'Copy' => 'কপি',
                'Copied' => 'কপিড',
                'Your Recent Links (Last 10)' => 'আপনার সাম্প্রতিক লিংকসমূহ (সর্বশেষ ১০টি)',
                'Stored for this browser session' => 'এই ব্রাউজার সেশনের জন্য সংরক্ষিত',
                'Private Service Mode' => 'প্রাইভেট সার্ভিস মোড',
                'Sign In to Shorten Links' => 'লিংক শর্ট করতে সাইন ইন করুন',
                'Sign In' => 'সাইন ইন',

                // Pricing Page
                'Simple, Transparent Plans' => 'সহজ ও স্বচ্ছ প্ল্যানসমূহ',
                'Scale your short links, QR codes, Bio profiles, custom domains, campaigns, and team workspaces with PayPal, bKash, or Bank Transfer.' => 'PayPal, bKash বা ব্যাংক ট্রান্সফারের মাধ্যমে আপনার শর্ট লিংক, QR কোড, বায়ো পেজ, কাস্টম ডোমেইন, ক্যাম্পেইন ও টিম ওয়ার্কস্পেস স্কেল করুন।',
                'Monthly' => 'মাসিক',
                'Yearly (Save 2 Months)' => 'বাৎসরিক (২ মাস সাশ্রয়)',
                'Popular' => 'জনপ্রিয়',
                'Free' => 'ফ্রি',
                '/month' => '/মাস',
                '/year' => '/বছর',
                'Unlimited' => 'আনলিমিটেড',
                'Start Free' => 'ফ্রিতে শুরু করুন',
                'Choose :plan' => ':plan বেছে নিন',

                // Blog & Help Center
                'Blog' => 'ব্লগ',
                'Blog & Product Updates' => 'ব্লগ ও প্রোডাক্ট আপডেট',
                'Guides, releases, and link-management best practices from JoypurHost.' => 'জয়পুরহোস্টের গাইড, নতুন রিলিজ এবং লিংক ম্যানেজমেন্টের সেরা কৌশল।',
                'All Posts' => 'সব পোস্ট',
                'No published articles yet.' => 'এখনো কোনো প্রকাশিত আর্টিকেল নেই।',
                'Read more →' => 'আরও পড়ুন →',
                'Help Center & FAQ' => 'হেল্প সেন্টার ও প্রশ্নোত্তর',
                'Help Center & Knowledge Base' => 'হেল্প সেন্টার ও নলেজ বেস',
                'Find answers about short links, custom domains, API keys, billing, and integrations.' => 'শর্ট লিংক, কাস্টম ডোমেইন, API কী, বিলিং ও ইন্টিগ্রেশন সম্পর্কিত উত্তর খুঁজুন।',
                'Search help articles (e.g. DNS, API, bKash)...' => 'হেল্প আর্টিকেল খুঁজুন (যেমন: DNS, API, bKash)...',
                'Search' => 'খুঁজুন',
                'No matching articles found.' => 'কোনো মিল থাকা আর্টিকেল পাওয়া যায়নি।',

                // Auth Pages
                'Log in to your account' => 'আপনার অ্যাকাউন্টে লগইন করুন',
                'Enter your email and password below to log in' => 'লগইন করতে নিচে আপনার ইমেইল ও পাসওয়ার্ড দিন',
                'Email address' => 'ইমেইল ঠিকানা',
                'Password' => 'পাসওয়ার্ড',
                'Forgot your password?' => 'পাসওয়ার্ড ভুলে গেছেন?',
                'Remember me' => 'আমাকে মনে রাখুন',
                'Log in' => 'লগইন',
                'Sign in with a passkey' => 'পাসকী দিয়ে সাইন ইন করুন',
                "Don't have an account?" => 'অ্যাকাউন্ট নেই?',
                'Sign up' => 'সাইন আপ করুন',
                'Create an account' => 'নতুন অ্যাকাউন্ট তৈরি করুন',
                'Enter your details below to create your account' => 'অ্যাকাউন্ট তৈরি করতে নিচে আপনার তথ্য দিন',
                'Name' => 'নাম',
                'Confirm password' => 'পাসওয়ার্ড নিশ্চিত করুন',
                'Create account' => 'অ্যাকাউন্ট তৈরি করুন',
                'Already have an account?' => 'ইতিমধ্যে অ্যাকাউন্ট আছে?',

                // Dashboard Sidebar
                'Platform' => 'প্ল্যাটফর্ম',
                'Dashboard' => 'ড্যাশবোর্ড',
                'Short Links' => 'শর্ট লিংক',
                'QR Codes' => 'QR কোড',
                'Bio Pages' => 'বায়ো পেজ',
                'Campaigns' => 'ক্যাম্পেইন',
                'Growth & Team' => 'গ্রোথ ও টিম',
                'Custom Domains' => 'কাস্টম ডোমেইন',
                'Tracking Pixels' => 'ট্র্যাকিং পিক্সেল',
                'Splash & Overlays' => 'স্প্ল্যাশ ও ওভারলে',
                'Team & Workspaces' => 'টিম ও ওয়ার্কস্পেস',
                'Billing & Plans' => 'বিলিং ও প্ল্যান',
                'AI & Developer' => 'AI ও ডেভেলপার',
                'AI Copilot' => 'AI কো-পাইলট',
                'Developer API' => 'ডেভেলপার API',
                'Integrations' => 'ইন্টিগ্রেশন',
                'Admin Panel' => 'অ্যাডমিন প্যানেল',
                'Settings' => 'সেটিংস',
                'Log out' => 'লগআউট',
                'Log Out' => 'লগআউট',
                'Protected by Google reCAPTCHA v3.' => 'Google reCAPTCHA v3 দ্বারা সুরক্ষিত।',
                'This URL shortener instance is restricted to authorized accounts.' => 'এই URL Shortener শুধুমাত্র অনুমোদিত অ্যাকাউন্টের জন্য সীমাবদ্ধ।',
                'Anonymous URL shortening is disabled by the administrator.' => 'অ্যাডমিনিস্ট্রেটর অ্যানোনিমাস URL শর্টেনিং বন্ধ রেখেছেন।',
                'Search Results for ":query" (:count)' => '":query"-এর জন্য অনুসন্ধানের ফলাফল (:count)',
            ],
        ];

        foreach ($uiStrings as $langCode => $pairs) {
            foreach ($pairs as $key => $value) {
                Translation::query()->updateOrCreate(
                    ['language_code' => $langCode, 'group' => 'ui', 'key' => $key],
                    ['value' => $value],
                );
            }
        }

        foreach ($globalStrings as $langCode => $pairs) {
            foreach ($pairs as $key => $value) {
                Translation::query()->updateOrCreate(
                    ['language_code' => $langCode, 'group' => '*', 'key' => $key],
                    ['value' => $value],
                );
            }
        }
    }
}

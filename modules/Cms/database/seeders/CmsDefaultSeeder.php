<?php

declare(strict_types=1);

namespace Modules\Cms\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cms\Enums\ContentStatus;
use Modules\Cms\Models\BlogCategory;
use Modules\Cms\Models\BlogPost;
use Modules\Cms\Models\CustomPage;
use Modules\Cms\Models\HelpArticle;
use Modules\Cms\Models\HelpCategory;

final class CmsDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $cat = BlogCategory::query()->updateOrCreate(
            ['slug' => 'product-updates'],
            ['name' => 'Product Updates', 'description' => 'Announcements and infrastructure insights from JoypurHost.', 'sort_order' => 1],
        );

        BlogPost::query()->updateOrCreate(
            ['slug' => 'introducing-joypurhost-url-shortener'],
            [
                'category_id' => $cat->id,
                'title' => 'Introducing JoypurHost URL Shortener',
                'excerpt' => 'Fast branded short links, QR codes, Link-in-Bio profiles, campaigns, and AI Copilot powered by JoypurHost infrastructure.',
                'content_markdown' => "## Built for Speed & Reliability\n\nJoypurHost URL Shortener brings together branded custom domains, real-time analytics, Geo/Device targeting, tracking pixels, and REST API v1 in one modular platform.\n\n### Highlights\n- Sub-millisecond Redis-cached redirects\n- Custom Domains with TXT/CNAME verification\n- Bio Profiles & Customizable QR Codes",
                'meta_title' => 'Introducing JoypurHost URL Shortener',
                'meta_description' => 'Learn how JoypurHost URL Shortener helps teams shorten, brand, and track links at scale.',
                'status' => ContentStatus::Published,
                'published_at' => now(),
            ],
        );

        CustomPage::query()->updateOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title' => 'Privacy Policy',
                'content_markdown' => "## Privacy First\n\nWe hash visitor IP addresses with daily rotating HMAC salts for unique click analytics and never sell personal data.",
                'show_in_footer' => true,
                'is_published' => true,
                'sort_order' => 1,
            ],
        );

        CustomPage::query()->updateOrCreate(
            ['slug' => 'terms-of-service'],
            [
                'title' => 'Terms of Service',
                'content_markdown' => "## Acceptable Use\n\nMalicious URLs, phishing links, and abusive redirect chains are strictly prohibited and automatically filtered by our moderation engine.",
                'show_in_footer' => true,
                'is_published' => true,
                'sort_order' => 2,
            ],
        );

        $helpCat = HelpCategory::query()->updateOrCreate(
            ['slug' => 'getting-started'],
            ['name' => 'Getting Started', 'description' => 'Quick guides for short links, custom domains, and API keys.', 'sort_order' => 1],
        );

        $faqs = [
            [
                'slug' => 'how-to-verify-custom-domain',
                'question' => 'How do I connect and verify my custom domain?',
                'answer_markdown' => 'Navigate to **Custom Domains** in your dashboard, enter your hostname (e.g. `go.yourdomain.com`), and publish the provided TXT or CNAME DNS record. Click **Verify DNS** to activate.',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'how-to-generate-api-key',
                'question' => 'How do I authenticate with REST API v1?',
                'answer_markdown' => 'Open **Developer API** (`/developer`), create a Sanctum Bearer token, and send `Authorization: Bearer YOUR_TOKEN` to `/api/v1/links`.',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'supported-payment-methods',
                'question' => 'Which payment gateways are supported for plan upgrades?',
                'answer_markdown' => 'We support **PayPal**, **bKash Tokenized Checkout**, and **Manual Bank Transfer** with instant invoice generation.',
                'is_featured' => false,
                'sort_order' => 3,
            ],
        ];

        foreach ($faqs as $faq) {
            HelpArticle::query()->updateOrCreate(
                ['slug' => $faq['slug']],
                [
                    'category_id' => $helpCat->id,
                    'question' => $faq['question'],
                    'answer_markdown' => $faq['answer_markdown'],
                    'is_featured' => $faq['is_featured'],
                    'is_published' => true,
                    'sort_order' => $faq['sort_order'],
                ],
            );
        }
    }
}

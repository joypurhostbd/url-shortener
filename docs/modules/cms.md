# CMS Module (`modules/Cms`)

Built-in **Blog**, **Custom Pages**, and **Dedicated Help Center / FAQ** managed directly inside Filament 5 with zero third-party CMS dependencies.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `cms_blog_categories` | Blog taxonomy | `slug` (unique), `name`, `description`, `sort_order` |
| `cms_blog_posts` | SEO-ready blog articles | `public_id`, `category_id`, `author_id`, `slug`, `title`, `excerpt`, `content_markdown`, `meta_title`, `meta_description`, `status`, `published_at`, `views_count` |
| `cms_pages` | Custom legal/marketing pages | `public_id`, `slug`, `title`, `content_markdown`, `show_in_footer`, `is_published`, `sort_order` |
| `cms_help_categories` | Help Center knowledge-base groups | `slug`, `name`, `description`, `sort_order` |
| `cms_help_articles` | Searchable FAQ articles with feedback | `public_id`, `category_id`, `slug`, `question`, `answer_markdown`, `is_featured`, `is_published`, `helpful_yes`, `helpful_no` |

## Public Routes, Security & Admin

- `SafeMarkdownRenderer` renders Markdown with `html_input => 'strip'` and `allow_unsafe_links => false` (zero raw HTML XSS).
- Routes: `/blog`, `/blog/category/{categorySlug}`, `/blog/{slug}` (gated by `Feature::Blog`); `/help`, `/help/{slug}`, `POST /help/{slug}/feedback` (gated by `Feature::HelpCenter`, rate-limited); `/pages/{slug}` (published footer links included automatically via `cms::partials.footer-links`).
- `CmsDefaultSeeder` seeds a launch blog post, Privacy Policy & Terms of Service pages, and 3 Getting Started Help Center articles.
- Filament 5 `CmsFilamentPlugin`: `BlogCategoryResource`, `BlogPostResource`, `CustomPageResource`, `HelpCategoryResource`, and `HelpArticleResource`.

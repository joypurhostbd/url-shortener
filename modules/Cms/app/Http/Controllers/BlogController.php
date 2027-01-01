<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Modules\Cms\Enums\ContentStatus;
use Modules\Cms\Models\BlogCategory;
use Modules\Cms\Models\BlogPost;
use Modules\Cms\Services\SafeMarkdownRenderer;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

final class BlogController extends Controller
{
    public function index(FeatureManager $features, ?string $categorySlug = null): View
    {
        abort_unless($features->enabled(Feature::Blog), 404);

        $categories = BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $activeCategory = $categorySlug !== null
            ? BlogCategory::query()->where('slug', $categorySlug)->firstOrFail()
            : null;

        $posts = BlogPost::query()
            ->with('category')
            ->where('status', ContentStatus::Published->value)
            ->when($activeCategory instanceof BlogCategory, static fn ($q) => $q->where('category_id', $activeCategory->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate((int) config('cms.posts_per_page', 12));

        return view('cms::blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
        ]);
    }

    public function show(string $slug, FeatureManager $features, SafeMarkdownRenderer $markdown): View
    {
        abort_unless($features->enabled(Feature::Blog), 404);

        $post = BlogPost::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('status', ContentStatus::Published->value)
            ->firstOrFail();

        BlogPost::query()->whereKey($post->id)->increment('views_count');

        return view('cms::blog.show', [
            'post' => $post,
            'renderedHtml' => $markdown->render($post->content_markdown),
        ]);
    }
}

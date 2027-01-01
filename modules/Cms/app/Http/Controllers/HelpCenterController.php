<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Cms\Models\HelpArticle;
use Modules\Cms\Models\HelpCategory;
use Modules\Cms\Services\SafeMarkdownRenderer;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

final class HelpCenterController extends Controller
{
    public function index(Request $request, FeatureManager $features): View
    {
        abort_unless($features->enabled(Feature::HelpCenter), 404);

        $search = trim((string) $request->query('q', ''));

        $categories = HelpCategory::query()
            ->with(['articles' => static fn ($q) => $q->where('is_published', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $results = $search !== ''
            ? HelpArticle::query()
                ->with('category')
                ->where('is_published', true)
                ->where(static function ($q) use ($search): void {
                    $like = '%'.$search.'%';
                    $q->where('question', 'like', $like)
                        ->orWhere('answer_markdown', 'like', $like);
                })
                ->orderBy('sort_order')
                ->limit(30)
                ->get()
            : collect();

        return view('cms::help.index', [
            'categories' => $categories,
            'search' => $search,
            'results' => $results,
        ]);
    }

    public function show(string $slug, FeatureManager $features, SafeMarkdownRenderer $markdown): View
    {
        abort_unless($features->enabled(Feature::HelpCenter), 404);

        $article = HelpArticle::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('cms::help.show', [
            'article' => $article,
            'renderedHtml' => $markdown->render($article->answer_markdown),
        ]);
    }

    public function feedback(string $slug, Request $request, FeatureManager $features): RedirectResponse
    {
        abort_unless($features->enabled(Feature::HelpCenter), 404);

        $article = HelpArticle::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $vote = (string) $request->input('helpful', 'yes');
        $column = $vote === 'no' ? 'helpful_no' : 'helpful_yes';

        HelpArticle::query()->whereKey($article->id)->increment($column);

        return redirect()
            ->route('cms.help.show', ['slug' => $article->slug])
            ->with('help_feedback', 'Thank you for your feedback!');
    }
}

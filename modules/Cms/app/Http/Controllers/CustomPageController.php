<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Modules\Cms\Models\CustomPage;
use Modules\Cms\Services\SafeMarkdownRenderer;

final class CustomPageController extends Controller
{
    public function show(string $slug, SafeMarkdownRenderer $markdown): View
    {
        $page = CustomPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('cms::pages.show', [
            'page' => $page,
            'renderedHtml' => $markdown->render($page->content_markdown),
        ]);
    }
}

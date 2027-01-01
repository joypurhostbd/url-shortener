<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

final class CmsController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('cms.blog.index');
    }
}

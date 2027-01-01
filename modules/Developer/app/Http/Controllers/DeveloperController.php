<?php

declare(strict_types=1);

namespace Modules\Developer\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

final class DeveloperController extends Controller
{
    public function index(): View
    {
        return view('developer::manage');
    }
}

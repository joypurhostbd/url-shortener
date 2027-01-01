<?php

declare(strict_types=1);

namespace Modules\Integration\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

final class IntegrationController extends Controller
{
    public function index(): View
    {
        return view('integration::manage');
    }
}

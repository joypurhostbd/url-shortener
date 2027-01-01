<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

final class AiCopilotController extends Controller
{
    public function index(): View
    {
        return view('ai-copilot::manage');
    }
}

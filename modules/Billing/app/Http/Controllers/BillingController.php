<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

final class BillingController extends Controller
{
    public function index(): View
    {
        return view('billing::manage');
    }
}

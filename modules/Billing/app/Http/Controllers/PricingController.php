<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Models\Plan;
use Modules\Billing\Services\PaymentGatewayManager;

final class PricingController extends Controller
{
    public function __invoke(PaymentGatewayManager $gateways): View
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_monthly_minor')
            ->get();

        return view('billing::pricing', [
            'plans' => $plans,
            'enabledGateways' => $gateways->enabledGateways(),
            'quotas' => PlanQuota::cases(),
            'features' => PlanFeature::cases(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use Illuminate\Support\Facades\DB;
use Modules\Billing\Models\Invoice;

final class InvoiceNumberGenerator
{
    public function next(): string
    {
        $prefix = strtoupper(trim((string) config('billing.invoice_prefix', 'JPH')));
        $year = now()->format('Y');
        $stem = "{$prefix}-{$year}-";

        return DB::transaction(static function () use ($stem): string {
            $latest = Invoice::query()
                ->where('invoice_number', 'like', $stem.'%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('invoice_number');

            $sequence = 1;
            if (is_string($latest) && str_starts_with($latest, $stem)) {
                $tail = substr($latest, strlen($stem));
                if (ctype_digit($tail)) {
                    $sequence = ((int) $tail) + 1;
                }
            }

            return $stem.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        });
    }
}

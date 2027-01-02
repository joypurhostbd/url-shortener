<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Billing\Models\Invoice;

final class InvoiceNumberGenerator
{
    /**
     * Hold the invoice-sequence lock across the caller's entire DB transaction
     * so concurrent checkouts cannot read the same sequence before commit.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function withSequenceLock(Closure $callback): mixed
    {
        $stem = $this->stem();

        return Cache::lock("billing:invoice_seq:{$stem}", 10)->block(5, $callback);
    }

    public function next(): string
    {
        $stem = $this->stem();

        $compute = static function () use ($stem): string {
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
        };

        return DB::transactionLevel() > 0 ? $compute() : DB::transaction($compute);
    }

    private function stem(): string
    {
        $prefix = strtoupper(trim((string) config('billing.invoice_prefix', 'JPH')));
        $year = now()->format('Y');

        return "{$prefix}-{$year}-";
    }
}

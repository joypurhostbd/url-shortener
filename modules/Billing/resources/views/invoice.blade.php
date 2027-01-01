<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->invoice_number }} — {{ $siteName }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-zinc-50 text-zinc-900 antialiased p-6 print:bg-white print:p-0">
    <div class="mx-auto max-w-3xl rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm print:border-0 print:shadow-none space-y-6">
        <div class="flex items-start justify-between border-b border-zinc-200 pb-6">
            <div>
                <h1 class="text-2xl font-bold text-indigo-700">{{ $siteName }}</h1>
                @if ($supportEmail !== '')
                    <p class="text-xs text-zinc-500">{{ $supportEmail }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Invoice</p>
                <p class="text-lg font-mono font-bold">{{ $invoice->invoice_number }}</p>
                <p class="text-xs text-zinc-500">Issued: {{ $invoice->created_at?->format('M d, Y') }}</p>
                <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $invoice->status->value === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $invoice->status->label() }}
                </span>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-sm">
            <div>
                <p class="text-xs font-semibold uppercase text-zinc-500">Billed To</p>
                <p class="font-medium">{{ $invoice->billing_snapshot['buyer_name'] ?? $invoice->user->name }}</p>
                <p class="text-zinc-600">{{ $invoice->billing_snapshot['buyer_email'] ?? $invoice->user->email }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-semibold uppercase text-zinc-500">Payment Method</p>
                <p class="font-medium">{{ $invoice->gateway->label() }}</p>
                @if ($invoice->paid_at)
                    <p class="text-xs text-emerald-700">Paid on {{ $invoice->paid_at->format('M d, Y H:i') }}</p>
                @endif
            </div>
        </div>

        <table class="w-full text-sm border-t border-b border-zinc-200">
            <thead>
                <tr class="text-left text-xs uppercase text-zinc-500 border-b border-zinc-200">
                    <th class="py-3">Description</th>
                    <th class="py-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="py-4">
                        <p class="font-medium">{{ $invoice->billing_snapshot['plan_name'] ?? $invoice->plan->name }} Subscription</p>
                        <p class="text-xs text-zinc-500">Billing cycle: {{ $invoice->billing_cycle->label() }}</p>
                    </td>
                    <td class="py-4 text-right font-medium">{{ $invoice->subtotalMoney()->format() }}</td>
                </tr>
            </tbody>
        </table>

        <div class="ml-auto max-w-xs space-y-1.5 text-sm">
            <div class="flex justify-between text-zinc-600">
                <span>Subtotal</span>
                <span>{{ $invoice->subtotalMoney()->format() }}</span>
            </div>
            <div class="flex justify-between text-zinc-600">
                <span>Tax / VAT</span>
                <span>{{ $invoice->taxMoney()->format() }}</span>
            </div>
            <div class="flex justify-between border-t border-zinc-200 pt-2 text-base font-bold">
                <span>Total ({{ $invoice->currency }})</span>
                <span>{{ $invoice->totalMoney()->format() }}</span>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 print:hidden">
            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Print / Save PDF
            </button>
        </div>
    </div>
</body>
</html>

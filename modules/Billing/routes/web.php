<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\BillingController;
use Modules\Billing\Http\Controllers\BillingWebhookController;
use Modules\Billing\Http\Controllers\InvoiceController;
use Modules\Billing\Http\Controllers\PaymentCallbackController;
use Modules\Billing\Http\Controllers\PricingController;

Route::get('/pricing', PricingController::class)->name('billing.pricing');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/invoices/{publicId}', [InvoiceController::class, 'show'])->name('billing.invoices.show');
    Route::get('/billing/receipts/{publicId}', [InvoiceController::class, 'downloadReceipt'])->name('billing.receipts.download');
    Route::get('/billing/callback/{gateway}', PaymentCallbackController::class)->name('billing.callback');
});

Route::post('/webhooks/billing/{gateway}', BillingWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('billing.webhook');

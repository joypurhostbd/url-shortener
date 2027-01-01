<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\PaymentTransaction;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InvoiceController extends Controller
{
    public function show(string $publicId): View
    {
        $user = $this->authenticatedUser();

        $invoice = Invoice::query()
            ->with(['plan', 'user', 'transactions'])
            ->where('public_id', $publicId)
            ->firstOrFail();

        Gate::forUser($user)->authorize('view', $invoice);

        return view('billing::invoice', [
            'invoice' => $invoice,
            'siteName' => (string) settings('general.site_name', config('app.name')),
            'supportEmail' => (string) settings('general.support_email', config('mail.from.address', '')),
        ]);
    }

    public function downloadReceipt(string $publicId): StreamedResponse
    {
        $user = $this->authenticatedUser();

        $transaction = PaymentTransaction::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        $canView = $transaction->user_id === $user->id || $user->hasAnyRole(RoleName::adminPanelRoles());
        abort_unless($canView, 403);

        abort_if($transaction->receipt_path === null || $transaction->receipt_path === '', 404);

        $disk = (string) config('billing.receipt_disk', 'local');
        abort_unless(Storage::disk($disk)->exists($transaction->receipt_path), 404);

        return Storage::disk($disk)->download($transaction->receipt_path);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}

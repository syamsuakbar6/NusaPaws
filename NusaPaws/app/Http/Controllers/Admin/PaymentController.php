<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService)
    {
        //
    }

    /**
     * Display the centralized payment verification queue for orders and grooming bookings.
     */
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));

        $payments = Payment::query()
            ->with(['user', 'payable', 'verifier'])
            ->when($statusFilter !== '', function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->orderByRaw("CASE WHEN status = 'awaiting_verification' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'selectedStatus' => $statusFilter,
            'awaitingCount' => Payment::query()->where('status', PaymentStatus::AwaitingVerification)->count(),
        ]);
    }

    /**
     * Approve a payment proof and automatically advance order/booking status.
     */
    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $this->paymentService->approve($payment, $request->user());

        return back()->with('success', "Pembayaran {$payment->payment_code} disetujui (Lunas). Status pesanan otomatis diperbarui.");
    }

    /**
     * Reject a payment proof with a clear reason.
     */
    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $this->paymentService->reject($payment, $request->user(), $validated['rejection_reason']);

        return back()->with('status', "Pembayaran {$payment->payment_code} ditolak. Pelanggan dapat mengunggah ulang bukti pembayaran.");
    }
}

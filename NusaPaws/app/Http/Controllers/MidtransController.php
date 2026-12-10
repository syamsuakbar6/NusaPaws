<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    public function __construct(protected MidtransService $midtransService)
    {
        //
    }

    /**
     * Generate or retrieve a Midtrans Snap token for the owner's payment.
     */
    public function token(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            abort(403);
        }

        $snapToken = $this->midtransService->createSnapToken($payment);

        return response()->json([
            'snap_token' => $snapToken,
            'client_key' => MidtransService::clientKey(),
        ]);
    }

    /**
     * Sync payment status directly with Midtrans Status API.
     */
    public function sync(Request $request, Payment $payment): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ($user === null || ($payment->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        $updated = $this->midtransService->syncStatus($payment);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $updated->status->value,
                'status_label' => $updated->status->label(),
            ]);
        }

        if ($updated->status === PaymentStatus::Paid) {
            return back()->with('success', 'Pembayaran Midtrans berhasil dikonfirmasi Lunas! Tombol Cetak Struk sudah aktif.');
        }

        if ($updated->status === PaymentStatus::Rejected) {
            return back()->with('error', $updated->rejection_reason ?? 'Transaksi Midtrans gagal atau kedaluwarsa.');
        }

        return back()->with('status', 'Status pembayaran di Midtrans masih menunggu penyelesaian. Selesaikan pembayaran lalu klik Periksa Status lagi.');
    }

    /**
     * Handle incoming Midtrans server-to-server webhook notification.
     */
    public function webhook(Request $request): JsonResponse
    {
        $this->midtransService->handleNotification($request->all());

        return response()->json([
            'status' => 'ok',
        ]);
    }
}

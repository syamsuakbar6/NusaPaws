<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService)
    {
        //
    }

    /**
     * Upload a payment proof image for the customer's payment.
     */
    public function uploadProof(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:transfer_bank,qris,ewallet'],
            'payment_channel' => ['nullable', 'string', 'max:50'],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->paymentService->submitProof(
            payment: $payment,
            proofFile: $request->file('proof_image'),
            paymentMethod: $validated['payment_method'] ?? null,
            paymentChannel: $validated['payment_channel'] ?? null,
        );

        return back()->with('success', 'Foto bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi Admin.');
    }

    /**
     * Stream the uploaded payment proof image only to the owner or an admin.
     */
    public function showProof(Request $request, Payment $payment): StreamedResponse
    {
        $user = $request->user();

        if ($user === null || ($payment->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        if ($payment->proof_image_path === null || ! Storage::disk('local')->exists($payment->proof_image_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payment->proof_image_path);
    }
}

<?php

namespace App\Services;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Store a payment proof image and move payment & payable to awaiting verification.
     *
     * @throws ValidationException
     */
    public function submitProof(
        Payment $payment,
        UploadedFile $proofFile,
        ?string $paymentMethod = null,
        ?string $paymentChannel = null,
    ): Payment {
        if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'proof_image' => 'Bukti pembayaran tidak dapat diunggah pada status pembayaran saat ini.',
            ]);
        }

        $storedPath = $proofFile->store('payment-proofs', 'local');

        return DB::transaction(function () use ($payment, $storedPath, $paymentMethod, $paymentChannel): Payment {
            $oldPath = $payment->proof_image_path;

            $payment->update([
                'payment_method' => $paymentMethod ?: $payment->payment_method,
                'payment_channel' => $paymentChannel ?? $payment->payment_channel,
                'proof_image_path' => $storedPath,
                'status' => PaymentStatus::AwaitingVerification,
                'rejection_reason' => null,
                'paid_at' => now(),
            ]);

            $payable = $payment->payable()->first();

            if ($payable instanceof Order) {
                $payable->update([
                    'status' => OrderStatus::AwaitingVerification,
                ]);
            } elseif ($payable instanceof GroomingBooking) {
                $payable->update([
                    'status' => GroomingStatus::AwaitingVerification,
                ]);
            }

            if ($oldPath !== null && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            return $payment->fresh();
        });
    }

    /**
     * Approve a payment and automatically advance the payable order or booking status.
     *
     * @throws ValidationException
     */
    public function approve(Payment $payment, User $admin): Payment
    {
        if ($payment->status === PaymentStatus::Paid) {
            throw ValidationException::withMessages([
                'payment' => 'Pembayaran ini sudah diverifikasi lunas sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($payment, $admin): Payment {
            $paidAt = $payment->paid_at ?? now();

            $payment->update([
                'status' => PaymentStatus::Paid,
                'rejection_reason' => null,
                'paid_at' => $paidAt,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $payable = $payment->payable()->first();

            if ($payable instanceof Order) {
                $payable->update([
                    'status' => OrderStatus::Processing,
                    'paid_at' => $paidAt,
                ]);
            } elseif ($payable instanceof GroomingBooking) {
                $payable->update([
                    'status' => GroomingStatus::Scheduled,
                    'paid_at' => $paidAt,
                ]);
            }

            return $payment->fresh();
        });
    }

    /**
     * Reject a payment proof so the customer can re-upload a valid proof.
     *
     * @throws ValidationException
     */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        if ($payment->status === PaymentStatus::Paid) {
            throw ValidationException::withMessages([
                'payment' => 'Pembayaran yang sudah lunas tidak dapat ditolak.',
            ]);
        }

        return DB::transaction(function () use ($payment, $admin, $reason): Payment {
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $payable = $payment->payable()->first();

            if ($payable instanceof Order) {
                $payable->update([
                    'status' => OrderStatus::PendingPayment,
                ]);
            } elseif ($payable instanceof GroomingBooking) {
                $payable->update([
                    'status' => GroomingStatus::PendingPayment,
                ]);
            }

            return $payment->fresh();
        });
    }
}

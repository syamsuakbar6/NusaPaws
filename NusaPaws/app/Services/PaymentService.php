<?php

namespace App\Services;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\NewAdminActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Get the configured payment methods and channels.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function methods(): array
    {
        /** @var array<string, array<string, mixed>> $methods */
        $methods = config('payments.methods', []);

        return $methods;
    }

    /**
     * Get shared validation rules for payment method and channel.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function methodValidationRules(bool $required = true): array
    {
        $methods = self::methods();
        $methodKeys = array_keys($methods);
        $channelKeys = [];

        foreach ($methods as $method) {
            foreach (array_keys($method['channels'] ?? []) as $channelKey) {
                $channelKeys[] = $channelKey;
            }
        }

        $presence = $required ? 'required' : 'nullable';

        return [
            'payment_method' => [$presence, 'string', Rule::in($methodKeys)],
            'payment_channel' => ['nullable', 'string', Rule::in($channelKeys)],
        ];
    }

    /**
     * Resolve a valid channel for the given payment method (defaults to the first channel).
     */
    public static function resolveChannel(string $method, ?string $channel): string
    {
        $methods = self::methods();
        $channels = $methods[$method]['channels'] ?? [];

        if ($channel !== null && isset($channels[$channel])) {
            return $channel;
        }

        $first = array_key_first($channels);

        if ($first === null) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran tidak valid.',
            ]);
        }

        return (string) $first;
    }

    /**
     * Get destination instruction details for a method and optional channel.
     *
     * @return array<string, mixed>
     */
    public static function channelDetails(string $method, ?string $channel): array
    {
        $methods = self::methods();
        $resolvedChannel = self::resolveChannel($method, $channel);

        return [
            'method_key' => $method,
            'method_label' => $methods[$method]['label'] ?? strtoupper($method),
            'channel_key' => $resolvedChannel,
            ...$methods[$method]['channels'][$resolvedChannel],
        ];
    }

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

        $effectiveMethod = $paymentMethod ?: $payment->payment_method;
        $effectiveChannel = self::resolveChannel($effectiveMethod, $paymentChannel ?? $payment->payment_channel);
        $storedPath = $proofFile->store('payment-proofs', 'local');

        $updatedPayment = DB::transaction(function () use ($payment, $storedPath, $effectiveMethod, $effectiveChannel): Payment {
            $oldPath = $payment->proof_image_path;

            $payment->update([
                'payment_method' => $effectiveMethod,
                'payment_channel' => $effectiveChannel,
                'gateway_provider' => 'manual',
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

            return $payment->fresh(['user', 'payable']);
        });

        NewAdminActivityNotification::notifyAdmins(
            title: 'Bukti Pembayaran Diunggah',
            message: "{$updatedPayment->user?->name} mengunggah bukti bayar untuk {$this->resolvePayableCode($updatedPayment)}",
            code: $updatedPayment->payment_code,
            activityType: 'payment_proof',
            url: route('admin.payments.index'),
            amount: (float) $updatedPayment->amount,
        );

        return $updatedPayment;
    }

    /**
     * Approve a manual payment and automatically advance the payable order or booking status.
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

        return $this->markPayableAsPaid($payment, $admin);
    }

    /**
     * Mark a payment as paid from an automated payment gateway callback or status sync.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function markPaidFromGateway(
        Payment $payment,
        ?string $transactionId = null,
        array $gatewayPayload = [],
        ?string $gatewayChannel = null,
    ): Payment {
        if ($payment->status === PaymentStatus::Paid) {
            return $payment->fresh(['user', 'payable']);
        }

        $updated = $this->markPayableAsPaid(
            payment: $payment,
            verifier: null,
            extraPaymentAttributes: [
                'payment_method' => 'midtrans',
                'payment_channel' => $gatewayChannel ?: ($payment->payment_channel ?: 'Snap'),
                'gateway_provider' => 'midtrans',
                'gateway_transaction_id' => $transactionId ?? $payment->gateway_transaction_id,
                'gateway_payload' => $gatewayPayload !== [] ? $gatewayPayload : $payment->gateway_payload,
            ],
        );

        NewAdminActivityNotification::notifyAdmins(
            title: 'Pembayaran Midtrans Lunas',
            message: "{$updated->user?->name} melunasi {$this->resolvePayableCode($updated)} via Midtrans",
            code: $updated->payment_code,
            activityType: 'payment_settled',
            url: route('admin.payments.index'),
            amount: (float) $updated->amount,
        );

        return $updated;
    }

    /**
     * Reject a manual payment proof so the customer can re-upload a valid proof.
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

        return $this->markPayableAsRejected($payment, $reason, $admin);
    }

    /**
     * Mark a payment as rejected/expired from payment gateway response.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function markRejectedFromGateway(
        Payment $payment,
        string $reason,
        ?string $transactionId = null,
        array $gatewayPayload = [],
    ): Payment {
        if ($payment->status === PaymentStatus::Paid) {
            return $payment->fresh(['user', 'payable']);
        }

        return $this->markPayableAsRejected(
            payment: $payment,
            reason: $reason,
            verifier: null,
            extraPaymentAttributes: [
                'gateway_provider' => 'midtrans',
                'gateway_transaction_id' => $transactionId ?? $payment->gateway_transaction_id,
                'gateway_payload' => $gatewayPayload !== [] ? $gatewayPayload : $payment->gateway_payload,
            ],
        );
    }

    /**
     * Shared transactional transition to mark a payment as Paid and update its Order or GroomingBooking.
     *
     * @param  array<string, mixed>  $extraPaymentAttributes
     */
    protected function markPayableAsPaid(
        Payment $payment,
        ?User $verifier = null,
        array $extraPaymentAttributes = [],
    ): Payment {
        return DB::transaction(function () use ($payment, $verifier, $extraPaymentAttributes): Payment {
            $paidAt = $payment->paid_at ?? now();

            $payment->update([
                ...$extraPaymentAttributes,
                'status' => PaymentStatus::Paid,
                'rejection_reason' => null,
                'paid_at' => $paidAt,
                'verified_by' => $verifier?->id,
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

            return $payment->fresh(['user', 'payable']);
        });
    }

    /**
     * Shared transactional transition to mark a payment as Rejected and revert its payable to PendingPayment.
     *
     * @param  array<string, mixed>  $extraPaymentAttributes
     */
    protected function markPayableAsRejected(
        Payment $payment,
        string $reason,
        ?User $verifier = null,
        array $extraPaymentAttributes = [],
    ): Payment {
        return DB::transaction(function () use ($payment, $reason, $verifier, $extraPaymentAttributes): Payment {
            $payment->update([
                ...$extraPaymentAttributes,
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_by' => $verifier?->id,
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

            return $payment->fresh(['user', 'payable']);
        });
    }

    /**
     * Resolve the display code of a payment's owning Order or GroomingBooking.
     */
    protected function resolvePayableCode(Payment $payment): string
    {
        return match (true) {
            $payment->payable instanceof Order => $payment->payable->order_code,
            $payment->payable instanceof GroomingBooking => $payment->payable->booking_code,
            default => $payment->payment_code,
        };
    }
}

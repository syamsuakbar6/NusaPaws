<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransService
{
    public function __construct(protected PaymentService $paymentService)
    {
        //
    }

    /**
     * Determine whether Midtrans API keys are configured in the environment.
     */
    public static function isConfigured(): bool
    {
        return trim((string) config('payments.midtrans.server_key')) !== ''
            && trim((string) config('payments.midtrans.client_key')) !== '';
    }

    /**
     * Get the configured Midtrans Client Key.
     */
    public static function clientKey(): string
    {
        return (string) config('payments.midtrans.client_key', '');
    }

    /**
     * Get the Snap JS script URL for Sandbox or Production.
     */
    public static function snapJsUrl(): string
    {
        return (bool) config('payments.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Get the Snap API base URL for Sandbox or Production.
     */
    protected function snapBaseUrl(): string
    {
        return (bool) config('payments.midtrans.is_production', false)
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    /**
     * Get the Core API base URL for status checks.
     */
    protected function apiBaseUrl(): string
    {
        return (bool) config('payments.midtrans.is_production', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Create or reuse a Midtrans Snap token for an unpaid Payment.
     *
     * @throws ValidationException
     */
    public function createSnapToken(Payment $payment): string
    {
        if (! self::isConfigured()) {
            throw ValidationException::withMessages([
                'midtrans' => 'Kunci API Midtrans Sandbox belum diatur di file .env.',
            ]);
        }

        if ($payment->status === PaymentStatus::Pending && $payment->snap_token !== null && $payment->gateway_provider === 'midtrans') {
            $payment = $this->syncStatus($payment);
        }

        if ($payment->status === PaymentStatus::Paid) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pembayaran ini sudah berstatus Lunas.',
            ]);
        }

        if ($payment->status === PaymentStatus::Rejected) {
            $payment->update([
                'payment_code' => 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'snap_token' => null,
                'gateway_transaction_id' => null,
                'rejection_reason' => null,
                'status' => PaymentStatus::Pending,
            ]);
        } elseif ($payment->snap_token !== null && $payment->gateway_provider === 'midtrans') {
            return $payment->snap_token;
        }

        $payment->loadMissing(['user', 'payable']);

        $grossAmount = (int) round((float) $payment->amount);
        $finishUrl = $this->resolveFinishUrl($payment);
        $payload = [
            'transaction_details' => [
                'order_id' => $payment->payment_code,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $payment->user?->name ?? 'Pelanggan NusaPaws',
                'email' => $payment->user?->email ?? '',
                'phone' => $payment->user?->phone ?? '',
            ],
            'callbacks' => [
                'finish' => $finishUrl,
                'unfinish' => $finishUrl,
                'error' => $finishUrl,
            ],
        ];

        $itemDetails = $this->buildItemDetails($payment, $grossAmount);
        if ($itemDetails !== []) {
            $payload['item_details'] = $itemDetails;
        }

        $serverKey = (string) config('payments.midtrans.server_key');
        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($this->snapBaseUrl().'/snap/v1/transactions', $payload);

        if (! $response->successful() || empty($response->json('token'))) {
            $errorDetail = $response->json('error_messages.0') ?? $response->body();

            throw ValidationException::withMessages([
                'midtrans' => 'Gagal membuat sesi pembayaran Midtrans: '.$errorDetail,
            ]);
        }

        $snapToken = (string) $response->json('token');

        $payment->update([
            'payment_method' => 'midtrans',
            'payment_channel' => 'Snap',
            'gateway_provider' => 'midtrans',
            'snap_token' => $snapToken,
            'gateway_payload' => $response->json(),
        ]);

        return $snapToken;
    }

    /**
     * Handle an incoming Midtrans server-to-server webhook notification.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleNotification(array $payload): Payment
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $configuredSignatureSecret = trim((string) config('payments.midtrans.signature_key'));
        $signingSecret = $configuredSignatureSecret !== ''
            ? $configuredSignatureSecret
            : (string) config('payments.midtrans.server_key');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $signingSecret === '') {
            abort(403, 'Signature Midtrans tidak lengkap.');
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$signingSecret);

        if (! hash_equals($expectedSignature, $signatureKey)) {
            abort(403, 'Signature Midtrans tidak valid.');
        }

        $payment = Payment::query()->where('payment_code', $orderId)->firstOrFail();

        return $this->applyGatewayStatus($payment, $payload);
    }

    /**
     * Query Midtrans Status API directly so localhost apps can sync without ngrok webhooks.
     */
    public function syncStatus(Payment $payment): Payment
    {
        if (! self::isConfigured()) {
            return $payment;
        }

        $serverKey = (string) config('payments.midtrans.server_key');
        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->get($this->apiBaseUrl().'/v2/'.$payment->payment_code.'/status');

        if (! $response->successful()) {
            return $payment;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        if (empty($data['transaction_status'])) {
            return $payment;
        }

        return $this->applyGatewayStatus($payment, $data);
    }

    /**
     * Apply Midtrans transaction status rules consistently across webhook and direct sync.
     *
     * @param  array<string, mixed>  $data
     */
    protected function applyGatewayStatus(Payment $payment, array $data): Payment
    {
        $transactionStatus = (string) ($data['transaction_status'] ?? '');
        $fraudStatus = (string) ($data['fraud_status'] ?? '');
        $transactionId = isset($data['transaction_id']) ? (string) $data['transaction_id'] : null;
        $paymentType = isset($data['payment_type']) ? Str::upper(str_replace('_', ' ', (string) $data['payment_type'])) : null;

        if (
            $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && in_array($fraudStatus, ['accept', ''], true))
        ) {
            return $this->paymentService->markPaidFromGateway(
                payment: $payment,
                transactionId: $transactionId,
                gatewayPayload: $data,
                gatewayChannel: $paymentType,
            );
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            return $this->paymentService->markRejectedFromGateway(
                payment: $payment,
                reason: "Transaksi Midtrans berstatus {$transactionStatus}. Silakan coba bayar ulang.",
                transactionId: $transactionId,
                gatewayPayload: $data,
            );
        }

        $payment->update([
            'gateway_provider' => 'midtrans',
            'gateway_transaction_id' => $transactionId ?? $payment->gateway_transaction_id,
            'gateway_payload' => $data,
        ]);

        return $payment->fresh();
    }

    /**
     * Build Midtrans item_details matching the exact integer gross_amount.
     *
     * @return array<int, array<string, int|string>>
     */
    protected function buildItemDetails(Payment $payment, int $grossAmount): array
    {
        $payable = $payment->payable;
        $items = [];

        if ($payable instanceof Order) {
            $payable->loadMissing('items');

            foreach ($payable->items as $item) {
                $items[] = [
                    'id' => 'PRD-'.$item->product_id,
                    'price' => (int) round((float) $item->unit_price),
                    'quantity' => (int) $item->quantity,
                    'name' => Str::limit($item->product_name, 50, ''),
                ];
            }

            $shipping = (int) round((float) $payable->shipping_cost);
            if ($shipping > 0) {
                $items[] = [
                    'id' => 'SHIPPING',
                    'price' => $shipping,
                    'quantity' => 1,
                    'name' => 'Biaya Pengiriman',
                ];
            }
        } elseif ($payable instanceof GroomingBooking) {
            $items[] = [
                'id' => 'GRM-'.$payable->grooming_service_id,
                'price' => (int) round((float) $payable->total_amount),
                'quantity' => 1,
                'name' => Str::limit($payable->service_name, 50, ''),
            ];
        }

        $sum = array_reduce(
            $items,
            fn (int $carry, array $item): int => $carry + ((int) $item['price'] * (int) $item['quantity']),
            0
        );

        return $sum === $grossAmount ? $items : [];
    }

    /**
     * Resolve the redirect URL after Midtrans Snap completes.
     */
    protected function resolveFinishUrl(Payment $payment): string
    {
        return match (true) {
            $payment->payable instanceof Order => route('orders.show', $payment->payable),
            $payment->payable instanceof GroomingBooking => route('grooming.bookings.show', $payment->payable),
            default => route('home'),
        };
    }
}

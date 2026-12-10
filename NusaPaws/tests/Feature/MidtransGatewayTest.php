<?php

namespace Tests\Feature;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Order;
use App\Models\Pet;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function enableMidtransSandboxConfig(): void
    {
        config([
            'payments.midtrans.is_production' => false,
            'payments.midtrans.merchant_id' => 'G123456789',
            'payments.midtrans.client_key' => 'SB-Mid-client-TestKey123',
            'payments.midtrans.server_key' => 'SB-Mid-server-TestKey123',
            'payments.midtrans.signature_key' => '',
        ]);
    }

    public function test_midtrans_configuration_state_affects_payment_panel_and_token_endpoint(): void
    {
        config([
            'payments.midtrans.client_key' => '',
            'payments.midtrans.server_key' => '',
        ]);

        $this->assertFalse(MidtransService::isConfigured());

        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 75000, 'stock' => 10]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Braga No. 12, Bandung',
                'payment_method' => 'midtrans',
                'payment_channel' => 'Snap',
            ])
            ->assertRedirect();

        $order = Order::query()->with('payment')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('MIDTRANS_SERVER_KEY')
            ->assertDontSee('data-midtrans-pay="', false)
            ->assertDontSee('app.sandbox.midtrans.com/snap/snap.js', false);

        $this->actingAs($customer)
            ->postJson(route('payments.midtrans.token', $order->payment))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['midtrans']);
    }

    public function test_owner_can_request_and_reuse_snap_token_and_regenerate_after_rejection(): void
    {
        $this->enableMidtransSandboxConfig();
        $this->assertTrue(MidtransService::isConfigured());

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create(['price' => 120000, 'stock' => 5]);

        $this->actingAs($owner)
            ->withSession(['cart' => [$product->id => 2]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Sudirman No. 45, Jakarta',
                'payment_method' => 'midtrans',
                'payment_channel' => 'Snap',
            ])
            ->assertRedirect();

        $order = Order::query()->with('payment')->firstOrFail();
        $originalPaymentCode = $order->payment->payment_code;

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bayar Sekarang dengan Midtrans')
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false);

        // Non-owner cannot generate Snap token for another user's payment
        $this->actingAs($otherUser)
            ->postJson(route('payments.midtrans.token', $order->payment))
            ->assertForbidden();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push(['token' => 'snap-token-first', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-first'], 201)
                ->push(['token' => 'snap-token-second', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-second'], 201),
            "https://api.sandbox.midtrans.com/v2/{$originalPaymentCode}/status" => Http::sequence()
                ->push(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 200)
                ->push(['status_code' => '407', 'order_id' => $originalPaymentCode, 'transaction_id' => 'mid-exp-1', 'transaction_status' => 'expire'], 200),
        ]);

        // First call creates and saves Snap token (passing finish, unfinish, and error callbacks)
        $this->actingAs($owner)
            ->postJson(route('payments.midtrans.token', $order->payment))
            ->assertOk()
            ->assertJson([
                'snap_token' => 'snap-token-first',
                'client_key' => 'SB-Mid-client-TestKey123',
            ]);

        Http::assertSent(function (Request $request) use ($order): bool {
            if (! str_contains($request->url(), '/snap/v1/transactions')) {
                return false;
            }

            $expectedUrl = route('orders.show', $order);

            return ($request['callbacks']['finish'] ?? null) === $expectedUrl
                && ($request['callbacks']['unfinish'] ?? null) === $expectedUrl
                && ($request['callbacks']['error'] ?? null) === $expectedUrl;
        });

        // Second call while still Pending & 404 on Midtrans reuses cached Snap token
        $this->actingAs($owner)
            ->postJson(route('payments.midtrans.token', $order->payment->fresh()))
            ->assertOk()
            ->assertJson([
                'snap_token' => 'snap-token-first',
            ]);

        // Third call when Midtrans expired the old transaction automatically regenerates a fresh payment_code & token
        $this->actingAs($owner)
            ->postJson(route('payments.midtrans.token', $order->payment->fresh()))
            ->assertOk()
            ->assertJson([
                'snap_token' => 'snap-token-second',
            ]);

        $freshPayment = $order->payment->fresh();
        $this->assertNotSame($originalPaymentCode, $freshPayment->payment_code);
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('snap-token-second', $freshPayment->snap_token);
    }

    public function test_midtrans_webhook_verifies_signature_and_handles_settlement_and_expiration(): void
    {
        $this->enableMidtransSandboxConfig();

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 85000, 'stock' => 10]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Malioboro No. 88, Yogyakarta',
                'payment_method' => 'midtrans',
                'payment_channel' => 'Snap',
            ])
            ->assertRedirect();

        $order = Order::query()->with('payment')->firstOrFail();
        $payment = $order->payment;
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $serverKey = 'SB-Mid-server-TestKey123';

        // Invalid signature is rejected with 403
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->payment_code,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        // Valid expiration webhook marks payment Rejected and keeps order PendingPayment
        $expireSignature = hash('sha512', $payment->payment_code.'202'.$grossAmount.$serverKey);
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->payment_code,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_id' => 'mid-tx-expire-001',
            'transaction_status' => 'expire',
            'payment_type' => 'qris',
            'signature_key' => $expireSignature,
        ])->assertOk();

        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame('mid-tx-expire-001', $payment->fresh()->gateway_transaction_id);

        // Valid settlement webhook settles payment, advances Order to Processing, notifies Admin, unlocks receipt
        $settleSignature = hash('sha512', $payment->payment_code.'200'.$grossAmount.$serverKey);
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->payment_code,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_id' => 'mid-tx-paid-002',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'signature_key' => $settleSignature,
        ])->assertOk();

        $settledPayment = $payment->fresh();
        $settledOrder = $order->fresh();

        $this->assertSame(PaymentStatus::Paid, $settledPayment->status);
        $this->assertSame('mid-tx-paid-002', $settledPayment->gateway_transaction_id);
        $this->assertSame('BANK TRANSFER', $settledPayment->payment_channel);
        $this->assertSame(OrderStatus::Processing, $settledOrder->status);
        $this->assertNotNull($settledOrder->paid_at);
        $this->assertTrue($settledOrder->canPrintReceipt());

        $this->actingAs($customer)
            ->get(route('receipts.order', $settledOrder))
            ->assertOk()
            ->assertSee($settledOrder->order_code);

        // Admin receives both NewOrder and Pembayaran Midtrans Lunas notifications
        $unreadNotifications = $admin->fresh()->unreadNotifications()->get();
        $this->assertSame(2, $unreadNotifications->count());
        $this->assertStringContainsString(
            'Pembayaran Midtrans Lunas',
            $unreadNotifications->toJson()
        );
    }

    public function test_customer_can_sync_midtrans_status_directly_for_grooming_booking_without_webhook(): void
    {
        $this->enableMidtransSandboxConfig();

        $customer = User::factory()->create();
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['price' => 150000]);

        $this->actingAs($customer)
            ->post(route('grooming.bookings.store'), [
                'pet_id' => $pet->id,
                'grooming_service_id' => $service->id,
                'scheduled_date' => now()->addDays(2)->toDateString(),
                'scheduled_time' => '10:00',
                'payment_method' => 'midtrans',
                'payment_channel' => 'Snap',
            ])
            ->assertRedirect();

        $booking = GroomingBooking::query()->with('payment')->firstOrFail();
        $paymentCode = $booking->payment->payment_code;

        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$paymentCode}/status" => Http::response([
                'status_code' => '200',
                'order_id' => $paymentCode,
                'transaction_id' => 'mid-tx-groom-999',
                'transaction_status' => 'capture',
                'fraud_status' => 'accept',
                'payment_type' => 'gopay',
            ], 200),
        ]);

        $this->actingAs($customer)
            ->post(route('payments.midtrans.sync', $booking->payment))
            ->assertRedirect()
            ->assertSessionHas('success');

        $freshBooking = $booking->fresh();
        $freshPayment = $booking->payment->fresh();

        $this->assertSame(PaymentStatus::Paid, $freshPayment->status);
        $this->assertSame('GOPAY', $freshPayment->payment_channel);
        $this->assertSame('mid-tx-groom-999', $freshPayment->gateway_transaction_id);
        $this->assertSame(GroomingStatus::Scheduled, $freshBooking->status);
        $this->assertTrue($freshBooking->canPrintReceipt());

        $this->actingAs($customer)
            ->get(route('receipts.grooming', $freshBooking))
            ->assertOk()
            ->assertSee($freshBooking->booking_code);
    }

    public function test_midtrans_webhook_uses_dedicated_signature_secret_key_when_configured(): void
    {
        $this->enableMidtransSandboxConfig();
        config(['payments.midtrans.signature_key' => 'dedicated-signature-secret-xyz']);

        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 60000, 'stock' => 5]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Merdeka No. 9, Bandung',
                'payment_method' => 'midtrans',
                'payment_channel' => 'Snap',
            ])
            ->assertRedirect();

        $order = Order::query()->with('payment')->firstOrFail();
        $payment = $order->payment;
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');

        $serverSigned = hash('sha512', $payment->payment_code.'200'.$grossAmount.'SB-Mid-server-TestKey123');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->payment_code,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $serverSigned,
        ])->assertForbidden();

        $dedicatedSigned = hash('sha512', $payment->payment_code.'200'.$grossAmount.'dedicated-signature-secret-xyz');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->payment_code,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_id' => 'mid-tx-sig-777',
            'transaction_status' => 'settlement',
            'signature_key' => $dedicatedSigned,
        ])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }
}

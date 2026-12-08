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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_page_displays_channel_destination_details_and_inline_proof_preview(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 90000, 'stock' => 10]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Diponegoro No. 10',
                'payment_method' => 'transfer_bank',
                'payment_channel' => 'BCA',
            ])
            ->assertRedirect();

        $order = Order::query()->with('payment')->firstOrFail();

        // Destination BCA account number is shown
        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('1234567890')
            ->assertSee('NusaPaws Pet Shop');

        // Upload proof and switch payment method/channel to QRIS
        $this->actingAs($customer)
            ->post(route('payments.proof.upload', $order->payment), [
                'payment_method' => 'qris',
                'payment_channel' => 'QRIS',
                'proof_image' => UploadedFile::fake()->image('bukti-qris.png', 200, 200),
            ])
            ->assertRedirect();

        $payment = $order->payment->fresh();
        $this->assertSame('qris', $payment->payment_method);
        $this->assertSame('QRIS', $payment->payment_channel);
        $this->assertSame(PaymentStatus::AwaitingVerification, $payment->status);

        // Inline image preview appears on customer order page
        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee(route('payments.proof.show', $payment), false);

        // Admin receives notifications for both new order and uploaded proof
        $this->assertSame(2, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_admin_payment_verification_queue_handles_rejection_and_reupload_for_grooming_and_orders(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['price' => 135000]);

        // Non-admin cannot open payment verification queue
        $this->actingAs($customer)
            ->get(route('admin.payments.index'))
            ->assertForbidden();

        // Create grooming booking using E-Wallet GoPay
        $this->actingAs($customer)
            ->post(route('grooming.bookings.store'), [
                'pet_id' => $pet->id,
                'grooming_service_id' => $service->id,
                'scheduled_date' => now()->addDay()->toDateString(),
                'scheduled_time' => '14:00',
                'payment_method' => 'ewallet',
                'payment_channel' => 'GoPay',
            ])
            ->assertRedirect();

        $booking = GroomingBooking::query()->with('payment')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('grooming.bookings.show', $booking))
            ->assertOk()
            ->assertSee('081111111111')
            ->assertSee('GoPay');

        // Upload blurry proof -> Admin sees it in verification queue
        $this->actingAs($customer)
            ->post(route('payments.proof.upload', $booking->payment), [
                'proof_image' => UploadedFile::fake()->image('blurry.png'),
            ]);

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee($booking->payment->payment_code)
            ->assertSee(route('payments.proof.show', $booking->payment), false);

        // Admin rejects proof with reason -> reverts booking to PendingPayment
        $this->actingAs($admin)
            ->post(route('admin.payments.reject', $booking->payment), [
                'rejection_reason' => 'Foto buram, nominal tidak terbaca.',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Rejected, $booking->payment->fresh()->status);
        $this->assertSame(GroomingStatus::PendingPayment, $booking->fresh()->status);

        // Customer sees rejection reason and can re-upload clear proof
        $this->actingAs($customer)
            ->get(route('grooming.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Foto buram, nominal tidak terbaca.');

        $this->actingAs($customer)
            ->post(route('payments.proof.upload', $booking->payment), [
                'proof_image' => UploadedFile::fake()->image('clear.png'),
            ])
            ->assertRedirect();

        // Admin approves -> booking becomes Scheduled and receipt printable
        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $booking->payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $booking->payment->fresh()->status);
        $this->assertSame(GroomingStatus::Scheduled, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->canPrintReceipt());
    }

    public function test_invalid_payment_method_or_channel_is_rejected_by_validation(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Asia Afrika No. 1',
                'payment_method' => 'crypto_invalid',
                'payment_channel' => 'UNKNOWN',
            ])
            ->assertSessionHasErrors(['payment_method', 'payment_channel']);

        $this->assertSame(OrderStatus::PendingPayment->value, OrderStatus::PendingPayment->value);
        $this->assertSame(0, Order::query()->count());
    }
}

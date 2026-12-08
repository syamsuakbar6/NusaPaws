<?php

namespace Tests\Feature;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Pet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogCheckoutAndFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_checkout_decrements_product_stock_automatically_and_cancel_restores_it(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 100000,
            'stock' => 10,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 3])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Sudirman No. 12, Jakarta',
                'payment_method' => 'transfer_bank',
                'payment_channel' => 'BCA',
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame(7, $product->stock);

        $order = Order::query()->firstOrFail();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(315000.0, (float) $order->total_amount);

        // Cancelling pending order restores stock
        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_checkout_prevents_overselling_when_stock_is_insufficient(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 2]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 5]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Melati No. 1',
                'payment_method' => 'qris',
            ])
            ->assertSessionHasErrors('cart');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_payment_proof_upload_admin_approval_shipping_and_receipt_confirmation_flow(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = Product::factory()->create(['price' => 80000, 'stock' => 5]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 2]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Mawar No. 9, Bandung',
                'payment_method' => 'transfer_bank',
                'payment_channel' => 'BCA',
            ]);

        $order = Order::query()->with('payment')->firstOrFail();
        $payment = $order->payment;

        // Upload proof image
        $this->actingAs($customer)
            ->post(route('payments.proof.upload', $payment), [
                'proof_image' => UploadedFile::fake()->image('bukti-transfer.png', 300, 300),
            ])
            ->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::AwaitingVerification, $payment->status);
        $this->assertSame(OrderStatus::AwaitingVerification, $order->status);
        $this->assertNotNull($payment->proof_image_path);
        Storage::disk('local')->assertExists($payment->proof_image_path);

        // Only owner and admin may view private payment proof
        $this->actingAs($otherCustomer)->get(route('payments.proof.show', $payment))->assertForbidden();
        $this->actingAs($customer)->get(route('payments.proof.show', $payment))->assertOk();
        $this->actingAs($admin)->get(route('payments.proof.show', $payment))->assertOk();

        // Admin approves payment -> Order automatically becomes Processing
        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        // Customer cannot confirm receipt before shipping
        $this->actingAs($customer)
            ->post(route('orders.confirm-receipt', $order))
            ->assertSessionHas('error');

        // Admin ships order
        $this->actingAs($admin)
            ->post(route('admin.orders.ship', $order), [
                'tracking_number' => 'JNE-99887766',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        // Customer confirms receipt -> records received_at timestamp & visible to Admin
        $this->actingAs($customer)
            ->post(route('orders.confirm-receipt', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Received, $order->status);
        $this->assertNotNull($order->received_at);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Sudah Diterima')
            ->assertSee($order->received_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s'));
    }

    public function test_admin_can_crud_products_and_grooming_services_and_update_prices(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $outlet = Outlet::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();

        // Create & update product price
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Snack Kucing Tuna',
                'category' => 'Snack',
                'description' => 'Camilan sehat',
                'price' => 35000,
                'stock' => 40,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'Snack Kucing Tuna')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Snack Kucing Tuna Premium',
                'category' => 'Snack',
                'description' => 'Camilan sehat edisi baru',
                'price' => 42000,
                'stock' => 50,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(42000.0, (float) $product->fresh()->price);

        // Soft delete product
        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted($product);

        // Create, update price, and soft-delete grooming service
        $this->actingAs($admin)
            ->post(route('admin.grooming-services.store'), [
                'outlet_id' => $outlet->id,
                'name' => 'Grooming Kucing Lengkap',
                'description' => 'Mandi, potong kuku, bersihkan telinga',
                'price' => 110000,
                'duration_minutes' => 60,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.grooming-services.index'));

        $service = GroomingService::query()->where('name', 'Grooming Kucing Lengkap')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.grooming-services.update', $service), [
                'outlet_id' => $outlet->id,
                'name' => 'Grooming Kucing Lengkap',
                'description' => 'Update harga baru',
                'price' => 125000,
                'duration_minutes' => 75,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.grooming-services.index'));

        $this->assertSame(125000.0, (float) $service->fresh()->price);

        $this->actingAs($admin)
            ->delete(route('admin.grooming-services.destroy', $service))
            ->assertRedirect(route('admin.grooming-services.index'));

        $this->assertSoftDeleted($service);
    }

    public function test_grooming_booking_payment_proof_and_admin_status_workflow(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['price' => 150000]);

        $this->actingAs($customer)
            ->post(route('grooming.bookings.store'), [
                'pet_id' => $pet->id,
                'grooming_service_id' => $service->id,
                'scheduled_date' => now()->addDay()->toDateString(),
                'scheduled_time' => '11:00',
                'payment_method' => 'qris',
                'payment_channel' => 'QRIS',
            ])
            ->assertRedirect();

        $booking = GroomingBooking::query()->with('payment')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('payments.proof.upload', $booking->payment), [
                'proof_image' => UploadedFile::fake()->image('qris-proof.png'),
            ])
            ->assertRedirect();

        $this->assertSame(GroomingStatus::AwaitingVerification, $booking->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $booking->payment))
            ->assertRedirect();

        $this->assertSame(GroomingStatus::Scheduled, $booking->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.grooming-bookings.status', $booking), [
                'status' => GroomingStatus::Completed->value,
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(GroomingStatus::Completed, $booking->status);
        $this->assertNotNull($booking->completed_at);
    }
}

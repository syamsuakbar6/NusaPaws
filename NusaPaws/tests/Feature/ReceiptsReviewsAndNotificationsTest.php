<?php

namespace Tests\Feature;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptsReviewsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_is_accessible_after_payment_and_protected_by_authorization(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Kibble Premium', 'price' => 120000]);

        $unpaidOrder = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::PendingPayment,
        ]);

        // Unpaid order receipt blocked
        $this->actingAs($customer)
            ->get(route('receipts.order', $unpaidOrder))
            ->assertForbidden();

        // Paid/Processing order receipt accessible to owner & admin, blocked for other user
        $paidOrder = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Processing,
            'paid_at' => now(),
            'subtotal' => 120000,
            'shipping_cost' => 15000,
            'total_amount' => 135000,
        ]);

        OrderItem::factory()->create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 120000,
            'subtotal' => 120000,
        ]);

        Payment::factory()->paid()->create([
            'payable_type' => Order::class,
            'payable_id' => $paidOrder->id,
            'user_id' => $customer->id,
            'amount' => 135000,
        ]);

        $this->actingAs($otherCustomer)->get(route('receipts.order', $paidOrder))->assertForbidden();

        $this->actingAs($customer)
            ->get(route('receipts.order', $paidOrder))
            ->assertOk()
            ->assertSee($paidOrder->order_code)
            ->assertSee('Cetak Struk')
            ->assertSee('window.print()', false);

        $this->actingAs($admin)
            ->get(route('receipts.order', $paidOrder))
            ->assertOk();

        // Grooming receipt check
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['price' => 110000]);
        $paidBooking = GroomingBooking::factory()->create([
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'outlet_id' => $service->outlet_id,
            'grooming_service_id' => $service->id,
            'service_name' => $service->name,
            'total_amount' => 110000,
            'status' => GroomingStatus::Scheduled,
            'paid_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('receipts.grooming', $paidBooking))
            ->assertOk()
            ->assertSee($paidBooking->booking_code)
            ->assertSee('Struk Layanan Grooming');
    }

    public function test_customer_can_rate_and_review_only_after_order_received_or_grooming_completed(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Pasir Kucing Wangi']);

        $shippedOrder = Order::factory()->shipped()->create(['user_id' => $customer->id]);
        $shippedItem = OrderItem::factory()->create([
            'order_id' => $shippedOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
        ]);

        // Cannot review before order is received
        $this->actingAs($customer)
            ->post(route('reviews.order-item.store', $shippedItem), [
                'rating' => 5,
                'comment' => 'Belum diterima',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Review::query()->count());

        // Confirm receipt -> can submit 5-star review once
        $shippedOrder->update(['status' => OrderStatus::Received, 'received_at' => now()]);

        $this->actingAs($customer)
            ->post(route('reviews.order-item.store', $shippedItem), [
                'rating' => 5,
                'comment' => 'Barang cepat sampai dan berkualitas!',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, Review::query()->count());

        // Duplicate review on same item blocked
        $this->actingAs($customer)
            ->post(route('reviews.order-item.store', $shippedItem), [
                'rating' => 4,
                'comment' => 'Duplikat',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Review::query()->count());

        // Product catalog shows average rating
        $this->get(route('catalog.products'))
            ->assertOk()
            ->assertSee('5.0 (1)');

        // Grooming booking review flow
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['name' => 'Grooming Spa Spesial']);
        $booking = GroomingBooking::factory()->completed()->create([
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'outlet_id' => $service->outlet_id,
            'grooming_service_id' => $service->id,
            'service_name' => $service->name,
        ]);

        $this->actingAs($customer)
            ->post(route('reviews.grooming.store', $booking), [
                'rating' => 5,
                'comment' => 'Anabul wangi banget setelah grooming!',
            ])
            ->assertSessionHas('success');

        $this->get(route('catalog.grooming'))
            ->assertOk()
            ->assertSee('5.0 (1)');
    }

    public function test_admin_bell_shows_red_badge_count_for_new_orders_and_bookings_and_marks_read(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'price' => 50000]);
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create(['price' => 95000]);

        // Place product order -> notifies admin
        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('orders.store'), [
                'shipping_address' => 'Jl. Kebon Jeruk No. 8',
                'payment_method' => 'transfer_bank',
            ]);

        // Place grooming booking -> notifies admin
        $this->actingAs($customer)
            ->post(route('grooming.bookings.store'), [
                'pet_id' => $pet->id,
                'grooming_service_id' => $service->id,
                'scheduled_date' => now()->addDay()->toDateString(),
                'scheduled_time' => '13:00',
                'payment_method' => 'qris',
            ]);

        $this->assertSame(2, $admin->fresh()->unreadNotifications()->count());

        // Customer never sees admin bell badge
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-admin-bell-badge', false);

        // Admin sees red badge with count 2
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-admin-bell-badge', false)
            ->assertSee('Pesanan Produk Baru')
            ->assertSee('Booking Grooming Baru');

        // Mark one notification as read
        $firstNotification = $admin->fresh()->unreadNotifications()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.notifications.read', $firstNotification->id))
            ->assertRedirect();

        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Mark all as read -> badge disappears
        $this->actingAs($admin)
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-admin-bell-badge', false);
    }
}

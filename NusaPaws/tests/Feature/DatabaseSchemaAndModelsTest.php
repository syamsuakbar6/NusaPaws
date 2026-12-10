<?php

namespace Tests\Feature;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Article;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_timezone_defaults_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_database_seeder_populates_core_records_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Customer)->count());
        $this->assertSame(1, Pet::query()->count());
        $this->assertSame(3, Outlet::query()->count());
        $this->assertSame(8, Product::query()->count());
        $this->assertSame(5, GroomingService::query()->count());
        $this->assertSame(1, Article::query()->count());

        $product = Product::query()->firstOrFail();
        $service = GroomingService::query()->firstOrFail();
        $outlet = Outlet::query()->firstOrFail();

        $this->assertStringContainsString('/images/products/', (string) $product->imageUrl());
        $this->assertStringContainsString('/images/grooming/', (string) $service->imageUrl());
        $this->assertStringContainsString('/images/outlets/', (string) $outlet->imageUrl());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('images/hero/hero-dog.jpg')
            ->assertSee($product->name);
    }

    public function test_orders_payments_and_soft_deleted_product_relationships_work(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => 50000, 'stock' => 10]);

        $order = Order::factory()->shipped()->create([
            'user_id' => $customer->id,
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'total_amount' => 110000,
        ]);

        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 50000,
            'subtotal' => 100000,
        ]);

        $payment = Payment::factory()->paid()->create([
            'payable_type' => Order::class,
            'payable_id' => $order->id,
            'user_id' => $customer->id,
            'amount' => 110000,
            'verified_by' => $admin->id,
        ]);

        $product->delete();
        $order->refresh();

        $this->assertTrue($order->canConfirmReceipt());
        $this->assertTrue($order->canPrintReceipt());
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment->status);
        $this->assertSame($product->id, $orderItem->fresh()->product->id);
        $this->assertSame($admin->id, $payment->verifier->id);
    }

    public function test_grooming_bookings_and_unique_reviews_constraint_work(): void
    {
        $customer = User::factory()->create();
        $pet = Pet::factory()->create(['user_id' => $customer->id]);
        $service = GroomingService::factory()->create();

        $booking = GroomingBooking::factory()->completed()->create([
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'outlet_id' => $service->outlet_id,
            'grooming_service_id' => $service->id,
            'service_name' => $service->name,
            'total_amount' => $service->price,
        ]);

        $this->assertSame(GroomingStatus::Completed, $booking->status);
        $this->assertTrue($booking->canBeReviewed());
        $this->assertTrue($booking->canPrintReceipt());

        Review::factory()->create([
            'user_id' => $customer->id,
            'reviewable_type' => GroomingService::class,
            'reviewable_id' => $service->id,
            'source_type' => GroomingBooking::class,
            'source_id' => $booking->id,
            'rating' => 5,
            'comment' => 'Pelayanan sangat ramah dan anabul bersih.',
        ]);

        $this->assertFalse($booking->fresh()->canBeReviewed());

        $this->expectException(QueryException::class);

        Review::factory()->create([
            'user_id' => $customer->id,
            'reviewable_type' => GroomingService::class,
            'reviewable_id' => $service->id,
            'source_type' => GroomingBooking::class,
            'source_id' => $booking->id,
            'rating' => 4,
        ]);
    }
}

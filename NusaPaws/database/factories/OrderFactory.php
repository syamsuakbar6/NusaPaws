<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = 150000;
        $shippingCost = 15000;

        return [
            'order_code' => 'NP-ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => User::factory(),
            'shipping_address' => fake()->address(),
            'shipping_cost' => $shippingCost,
            'subtotal' => $subtotal,
            'total_amount' => $subtotal + $shippingCost,
            'status' => OrderStatus::PendingPayment,
            'tracking_number' => null,
            'notes' => null,
            'paid_at' => null,
            'shipped_at' => null,
            'received_at' => null,
        ];
    }

    /**
     * Indicate that the order has been shipped.
     */
    public function shipped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Shipped,
            'tracking_number' => 'NP-TRK-'.Str::upper(Str::random(8)),
            'paid_at' => now()->subDay(),
            'shipped_at' => now()->subHours(6),
        ]);
    }

    /**
     * Indicate that the order has been received by the customer.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Received,
            'tracking_number' => 'NP-TRK-'.Str::upper(Str::random(8)),
            'paid_at' => now()->subDays(2),
            'shipped_at' => now()->subDay(),
            'received_at' => now(),
        ]);
    }
}

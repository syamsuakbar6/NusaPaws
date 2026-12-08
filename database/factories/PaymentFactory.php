<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payable_type' => Order::class,
            'payable_id' => Order::factory(),
            'user_id' => User::factory(),
            'payment_code' => 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'payment_method' => 'transfer_bank',
            'payment_channel' => 'BCA',
            'amount' => 165000,
            'status' => PaymentStatus::Pending,
            'proof_image_path' => null,
            'rejection_reason' => null,
            'paid_at' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    /**
     * Indicate that the payment has been verified and paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Paid,
            'paid_at' => now()->subHour(),
            'verified_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\GroomingStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Outlet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GroomingBooking>
 */
class GroomingBookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_code' => 'NP-GRM-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => User::factory(),
            'pet_id' => Pet::factory(),
            'outlet_id' => Outlet::factory(),
            'grooming_service_id' => GroomingService::factory(),
            'service_name' => 'Mandi Sehat & Wangi',
            'total_amount' => 125000,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'scheduled_time' => '10:00:00',
            'notes' => null,
            'status' => GroomingStatus::PendingPayment,
            'paid_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that the grooming booking is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => GroomingStatus::Completed,
            'paid_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
    }
}

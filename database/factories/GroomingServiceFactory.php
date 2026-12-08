<?php

namespace Database\Factories;

use App\Models\GroomingService;
use App\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GroomingService>
 */
class GroomingServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Mandi Sehat & Wangi',
            'Grooming Kutu & Jamur',
            'Cukur Rapi Full Styling',
            'Spa & Perawatan Bulu',
        ]).' '.fake()->unique()->numberBetween(1, 999);

        return [
            'outlet_id' => Outlet::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'description' => fake()->sentence(12),
            'price' => fake()->randomElement([85000, 125000, 175000, 220000]),
            'duration_minutes' => fake()->randomElement([45, 60, 90, 120]),
            'is_active' => true,
        ];
    }
}

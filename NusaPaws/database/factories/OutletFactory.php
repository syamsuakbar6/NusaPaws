<?php

namespace Database\Factories;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Outlet>
 */
class OutletFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'NusaPaws '.fake()->city(),
            'address' => fake()->address(),
            'operating_hours' => '09:00 - 20:00 WIB',
            'phone' => fake()->numerify('021#######'),
            'is_active' => true,
        ];
    }
}

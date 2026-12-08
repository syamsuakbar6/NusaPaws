<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $species = fake()->randomElement(['Kucing', 'Anjing']);

        return [
            'user_id' => User::factory(),
            'name' => fake()->firstName(),
            'species' => $species,
            'breed' => $species === 'Kucing'
                ? fake()->randomElement(['Persia', 'British Shorthair', 'Domestik'])
                : fake()->randomElement(['Poodle', 'Golden Retriever', 'Shiba Inu']),
            'age_months' => fake()->numberBetween(3, 72),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

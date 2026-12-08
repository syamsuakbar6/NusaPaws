<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\PetDailyNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetDailyNote>
 */
class PetDailyNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pet_id' => Pet::factory(),
            'note_date' => now()->toDateString(),
            'note' => fake()->sentence(10),
        ];
    }
}

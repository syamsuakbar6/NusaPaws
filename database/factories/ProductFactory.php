<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'category' => fake()->randomElement(['Makanan Kucing', 'Makanan Anjing', 'Vitamin & Obat', 'Aksesoris']),
            'description' => fake()->paragraph(),
            'price' => fake()->randomElement([45000, 75000, 120000, 185000, 250000]),
            'stock' => fake()->numberBetween(5, 50),
            'image_path' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => 0,
        ]);
    }
}

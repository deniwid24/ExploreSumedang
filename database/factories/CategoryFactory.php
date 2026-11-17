<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'destination',
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(3),
            'description' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function destination(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => 'destination']);
    }

    public function umkm(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => 'umkm']);
    }
}

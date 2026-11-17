<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Destination>
 */
class DestinationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory()->destination(),
            'created_by' => null,
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(4),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'district' => 'Sumedang Selatan',
            'latitude' => null,
            'longitude' => null,
            'ticket_price' => null,
            'opening_hours' => null,
            'status' => 'draft',
            'published_at' => null,
        ];
    }
}

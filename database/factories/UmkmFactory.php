<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Umkm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Umkm>
 */
class UmkmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory()->umkm(),
            'owner_id' => null,
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(4),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'district' => 'Sumedang Selatan',
            'latitude' => null,
            'longitude' => null,
            'contact_phone' => null,
            'website_url' => null,
            'opening_hours' => null,
            'status' => 'draft',
            'published_at' => null,
        ];
    }
}

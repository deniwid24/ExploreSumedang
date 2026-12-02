<?php

namespace Database\Factories;

use App\Models\Umkm;
use App\Models\UmkmProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UmkmProduct> */
class UmkmProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'umkm_id' => Umkm::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'price_rupiah' => fake()->numberBetween(1000, 75000),
            'unit' => 'porsi',
            'kind' => 'food',
            'status' => 'draft',
            'is_available' => true,
        ];
    }
}

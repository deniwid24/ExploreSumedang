<?php

namespace Database\Factories;

use App\Models\Umkm;
use App\Models\UmkmImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends Factory<UmkmImage>
 */
class UmkmImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'umkm_id' => Umkm::factory(),
            'disk' => 'public',
            'path' => 'umkms/'.fake()->uuid().'.jpg',
            'alt_text' => fake()->sentence(),
            'caption' => null,
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->sequence(fn (Sequence $sequence): array => ['sort_order' => $sequence->index]);
    }
}

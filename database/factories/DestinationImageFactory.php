<?php

namespace Database\Factories;

use App\Models\Destination;
use App\Models\DestinationImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends Factory<DestinationImage>
 */
class DestinationImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'destination_id' => Destination::factory(),
            'disk' => 'public',
            'path' => 'destinations/'.fake()->uuid().'.jpg',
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

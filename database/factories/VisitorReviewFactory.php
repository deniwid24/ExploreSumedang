<?php

namespace Database\Factories;

use App\Models\Destination;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorReview>
 */
class VisitorReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'destination_id' => fn (array $attributes) => empty($attributes['umkm_id']) ? Destination::factory() : null,
            'display_name' => 'Pengunjung Contoh',
            'rating' => fake()->numberBetween(1, 5),
            'body' => fake()->sentence(),
        ];
    }

    public function approved(): static
    {
        return $this->moderated('approved');
    }

    public function rejected(): static
    {
        return $this->moderated('rejected');
    }

    private function moderated(string $status): static
    {
        return $this->state([
            'status' => $status,
            'reviewed_by' => User::factory()->state(['role' => 'admin']),
            'reviewed_at' => now(),
            'decision_reason' => 'Keputusan moderasi untuk data pengujian.',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerApplication> */
class PartnerApplicationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'owner_whatsapp' => '+62812'.fake()->numerify('########'),
            'business_name' => fake()->company(),
            'category_id' => Category::factory()->umkm(),
            'business_address' => fake()->address(),
            'terms_version' => config('partner-registration.terms_version'),
            'terms_accepted_at' => now(),
        ];
    }
}

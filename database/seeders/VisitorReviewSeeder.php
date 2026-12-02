<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Database\Seeder;

class VisitorReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $destinations = Destination::query()->publiclyVisible()->where('slug', 'like', 'demo-%')->get();
        $businesses = Umkm::query()->publiclyVisible()->where('slug', 'like', 'demo-umkm-%')->get();
        foreach ($destinations->toBase()->concat($businesses) as $target) {
            $target->reviews()->firstOrCreate(
                ['display_name' => 'Contoh untuk moderasi', 'body' => 'Data contoh untuk menguji antrean ulasan.'],
                ['rating' => 4],
            );
        }
    }
}

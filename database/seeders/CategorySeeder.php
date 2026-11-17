<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['slug' => 'demo-alam', 'name' => 'Alam — Data Contoh', 'sort_order' => 10],
            ['slug' => 'demo-budaya', 'name' => 'Budaya — Data Contoh', 'sort_order' => 20],
        ] as $category) {
            Category::query()->firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'type' => 'destination',
                    'name' => $category['name'],
                    'description' => 'Data contoh untuk demonstrasi katalog wisata. Bukan klasifikasi destinasi terverifikasi.',
                    'is_active' => true,
                    'sort_order' => $category['sort_order'],
                ],
            );
        }
    }
}

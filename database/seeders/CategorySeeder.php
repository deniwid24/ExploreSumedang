<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(?string $type = null): void
    {
        $examples = [
            ['slug' => 'demo-alam', 'name' => 'Alam — Data Contoh', 'sort_order' => 10],
            ['slug' => 'demo-budaya', 'name' => 'Budaya — Data Contoh', 'sort_order' => 20],
            ['slug' => 'demo-umkm-kategori-kuliner', 'name' => 'Kuliner — Data Contoh', 'sort_order' => 10, 'type' => 'umkm'],
            ['slug' => 'demo-umkm-kategori-kerajinan', 'name' => 'Kerajinan — Data Contoh', 'sort_order' => 20, 'type' => 'umkm'],
        ];

        foreach ($examples as $category) {
            $categoryType = $category['type'] ?? 'destination';

            if ($type !== null && $type !== $categoryType) {
                continue;
            }

            if (Category::query()->whereRaw('lower(slug) = ?', [strtolower($category['slug'])])->exists()) {
                continue;
            }

            Category::query()->firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'type' => $categoryType,
                    'name' => $category['name'],
                    'description' => $categoryType === 'umkm'
                        ? 'Kategori contoh untuk demonstrasi katalog UMKM.'
                        : 'Data contoh untuk demonstrasi katalog wisata. Bukan klasifikasi destinasi terverifikasi.',
                    'is_active' => true,
                    'sort_order' => $category['sort_order'],
                ],
            );
        }
    }
}

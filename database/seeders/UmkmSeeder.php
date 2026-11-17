<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Umkm;
use Illuminate\Database\Seeder;

class UmkmSeeder extends Seeder
{
    public function run(): void
    {
        $this->callWith(CategorySeeder::class, ['type' => 'umkm']);

        foreach ([
            ['demo-umkm-kuliner', 'Dapur Demonstrasi', 'demo-umkm-kategori-kuliner'],
            ['demo-umkm-kerajinan', 'Studio Kriya Demonstrasi', 'demo-umkm-kategori-kerajinan'],
            ['demo-umkm-kudapan', 'Gerai Kudapan Demonstrasi', 'demo-umkm-kategori-kuliner'],
        ] as [$slug, $name, $categorySlug]) {
            $category = Category::query()->where('slug', $categorySlug)
                ->where('type', 'umkm')->where('is_active', true)->first();

            if ($category === null) {
                continue;
            }

            Umkm::withTrashed()->firstOrCreate(['slug' => $slug], [
                'category_id' => $category->id,
                'name' => $name.' — Data Contoh',
                'summary' => 'Entri fiktif untuk mendemonstrasikan katalog usaha lokal.',
                'description' => 'Data contoh untuk proyek UAS ExploreSumedang. Entri ini menggambarkan cara profil usaha ditampilkan dan tidak mewakili bisnis nyata.',
                'address' => 'Tidak ada alamat fisik untuk entri demonstrasi.',
                'district' => 'Kecamatan tidak dicantumkan (data contoh)',
                'status' => 'published',
                'published_at' => now(),
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Http\PublicCatalog;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CanonicalUmkmCategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $sortOrder = 10;

            foreach (PublicCatalog::BUSINESSES as $slug => $name) {
                $matches = Category::query()->whereRaw('lower(slug) = ?', [$slug])->lockForUpdate()->get();
                $category = $matches->first() ?? Category::query()->firstOrCreate(['slug' => $slug], [
                    'name' => $name,
                    'type' => 'umkm',
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]);

                if ($matches->count() > 1 || $category->slug !== $slug || $category->type !== 'umkm' || ! $category->is_active) {
                    throw new RuntimeException("Kategori {$slug} berkonflik. Periksa slug, tipe, dan status aktif kategori.");
                }

                $sortOrder += 10;
            }
        }, 3);
    }
}

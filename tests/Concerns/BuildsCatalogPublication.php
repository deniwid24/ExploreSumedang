<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

trait BuildsCatalogPublication
{
    use BuildsCatalogPhotoPackage;

    private function culinaryDrafts(array $photos = []): array
    {
        $this->isolatePhotoStorage();
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create(['name' => 'Kedai Sukamaju', 'slug' => 'kedai-sukamaju']);
        $meal = UmkmProduct::factory()->for($business)->create(['name' => 'Nasi Timbel', 'unit' => 'porsi', 'price_rupiah' => 24000]);
        $drink = UmkmProduct::factory()->for($business)->create(['name' => 'Teh Dingin', 'unit' => 'gelas', 'kind' => 'drink', 'price_rupiah' => 8000]);
        $source = [
            'source_id' => 'kuliner-01', 'category_source' => 'kuliner', 'source_verification' => 'pending',
            'name' => $business->name, 'address' => $business->address, 'images' => array_keys($photos),
            'menu_items' => [
                ['name' => $meal->name, 'price_idr' => 24000, 'unit' => 'porsi', 'kind' => 'food', 'unit_review' => 'pending_operator_approval'],
                ['name' => $drink->name, 'price_idr' => 8000, 'unit' => 'gelas', 'kind' => 'drink'],
                ['name' => 'Menu Lain', 'price_idr' => 8000, 'unit_review' => 'needs_evidence'],
            ],
        ];
        $this->writePhotoPackage([$source], $photos);

        return [$business, $meal, $drink, $source];
    }

    private function writeVerification(array $entries): void
    {
        File::put(storage_path('app/private/verifikasi.json'), json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function culinaryVerification(): array
    {
        return [
            'kuliner-01' => ['evidence' => 'Identitas, alamat dan deskripsi dikonfirmasi.'],
            'kuliner-01#1' => ['evidence' => 'Harga dan satuan dikonfirmasi.'],
            'kuliner-01#2' => ['evidence' => 'Harga dan satuan dikonfirmasi.', 'availability_evidence' => 'Gerai mengonfirmasi menu tersedia.'],
        ];
    }

    private function publicationReport(array $options = []): array
    {
        if (! isset($options['--rollback'])) {
            $options += ['--batch' => [self::BATCH]];
        }
        $exit = Artisan::call('app:publish-catalog', $options + ['--json' => true, '--no-interaction' => true]);
        $output = Artisan::output();
        $this->assertSame(0, $exit, $output);

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function applyPublication(string $approval, array $options = []): array
    {
        return $this->publicationReport($options + ['--apply' => true, '--approve' => $approval, '--verify' => 'verifikasi.json', '--journal' => 'publikasi.json']);
    }
}

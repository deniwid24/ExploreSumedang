<?php

namespace Tests\Feature;

use App\Http\BinoCatalog;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class ImportCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    private const PACKAGE = 'catalog-import-test';

    public function test_dry_run_reports_planned_records_without_writing_catalog_or_media(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $photo = 'images/kuliner-01/01.png';
        $this->package([$this->business(['images' => [$photo]])], [$photo => $this->png()]);
        $before = Storage::disk('local')->allFiles();

        $report = $this->report(['--copy-approved-photos' => true]);

        $this->assertSame('dry-run', $report['mode']);
        $this->assertSame(1, $report['counts']['kuliner']['record']['created']);
        $this->assertSame(1, $report['counts']['kuliner']['photo']['skipped']);
        $this->assertDatabaseCount('umkms', 0);
        $this->assertSame($before, Storage::disk('local')->allFiles());
    }

    public function test_apply_creates_draft_destination_business_and_priced_product_in_their_categories(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'wisata-alam']);
        $businessCategory = Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $this->package([
            $this->business(['source_id' => 'wisata-01', 'category_source' => 'wisata', 'name' => 'Wisata Uji', 'ticket_price_idr' => 12500,
                'opening_hours' => 'Senin – Jum’at dari Pukul 10.00 – 21.00, Sabtu dan Minggu Pukul 08.00 - 22.00']),
            $this->business(['contact_as_supplied' => '08100000000', 'menu_items' => [$this->menu()]]),
        ]);

        $report = $this->apply(['--destination-category' => 'wisata-alam']);

        $this->assertSame('apply', $report['mode']);
        $this->assertDatabaseHas('destinations', ['category_id' => $category->id, 'slug' => 'wisata-uji', 'district' => 'Sumedang Selatan',
            'ticket_price' => 12500, 'status' => 'draft', 'published_at' => null, 'created_by' => null]);
        $this->assertSame('08.00 - 22.00', Destination::sole()->opening_hours['sunday']);
        $this->assertSame('10.00 – 21.00', Destination::sole()->opening_hours['friday']);
        $this->assertDatabaseHas('umkms', ['category_id' => $businessCategory->id, 'slug' => 'warung-uji', 'district' => 'Sumedang Selatan',
            'status' => 'draft', 'published_at' => null, 'owner_id' => null, 'contact_phone' => null]);
        $this->assertDatabaseHas('umkm_products', ['umkm_id' => Umkm::sole()->id, 'name' => 'Menu Uji', 'price_rupiah' => 29000,
            'unit' => 'porsi', 'status' => 'draft']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bungkeng_requires_category_choice_and_merges_cross_category_rows_only_once(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $souvenir = Category::factory()->create(['type' => 'umkm', 'slug' => 'oleh-oleh']);
        $this->package([
            $this->business(['name' => 'Tahu Bungkeng', 'address' => 'Jl. Sebelas April No.53, Kotakaler, Kec. Sumedang Utara, Kabupaten Sumedang',
                'opening_hours' => 'Senin – Minggu, Pukul 07.00-18.00', 'menu_items' => [$this->menu()]]),
            $this->business(['source_id' => 'oleh-oleh-01', 'category_source' => 'oleh-oleh', 'name' => 'Tahu Bungkeng',
                'address' => 'Jl. Sebelas April No. 53, Kotakaler, Sumedang Utara.', 'product_summary' => 'Tahu Sumedang', 'description' => null]),
        ]);

        $preview = $this->report();
        $this->assertSame(1, $preview['counts']['kuliner']['record']['skipped']);
        $this->assertSame(1, $preview['counts']['oleh-oleh']['record']['duplicate']);
        $this->apply(['--bungkeng-category' => 'oleh-oleh']);

        $this->assertDatabaseCount('umkms', 1);
        $this->assertDatabaseCount('umkm_products', 1);
        $this->assertDatabaseHas('umkms', ['slug' => 'tahu-bungkeng', 'category_id' => $souvenir->id, 'summary' => 'Tahu Sumedang']);
        $this->assertSame('07.00-18.00', Umkm::sole()->opening_hours['monday']);
    }

    public function test_repeat_import_does_not_create_duplicates_or_overwrite_existing_catalog(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $this->package([$this->business(['menu_items' => [$this->menu()]])]);
        $this->apply();
        $record = Umkm::sole();
        $record->update(['description' => 'Dikelola administrator.']);

        $report = $this->apply();

        $this->assertSame(1, $report['counts']['kuliner']['record']['duplicate']);
        $this->assertSame('Dikelola administrator.', $record->fresh()->description);
        $this->assertDatabaseCount('umkms', 1);
        $this->assertDatabaseCount('umkm_products', 1);
    }

    public function test_only_an_explicitly_selected_unowned_draft_can_be_updated(): void
    {
        $category = Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $owner = User::factory()->create(['role' => 'mitra']);
        $owned = Umkm::factory()->for($category)->for($owner, 'owner')->create([
            'name' => 'Warung Mitra', 'slug' => 'warung-mitra', 'address' => 'Jalan Uji, Kec. Sumedang Sel.',
        ]);
        $unowned = Umkm::factory()->for($category)->create([
            'name' => 'Warung Uji', 'slug' => 'warung-uji', 'address' => 'Jalan Uji, Kec. Sumedang Sel.', 'owner_id' => null,
        ]);
        $this->package([$this->business(), $this->business(['source_id' => 'kuliner-02', 'name' => 'Warung Mitra'])]);

        $report = $this->apply(['--update-draft' => ['kuliner-01', 'kuliner-02']]);

        $this->assertSame(1, $report['counts']['kuliner']['record']['updated']);
        $this->assertSame(1, $report['counts']['kuliner']['record']['duplicate']);
        $this->assertSame('Deskripsi dari sumber uji.', $unowned->fresh()->description);
        $this->assertSame($owned->description, $owned->fresh()->description);
        $this->assertSame($owner->id, $owned->fresh()->owner_id);
    }

    public function test_incomplete_rows_and_unverified_craft_identities_are_held(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kerajinan']);
        $this->package([
            $this->business(['description' => null, 'address' => null]),
            $this->business(['source_id' => 'kuliner-02', 'name' => 'Usaha Lengkap', 'menu_items' => [$this->menu(['unit' => null])]]),
            $this->business(['source_id' => 'kerajinan-01', 'category_source' => 'kerajinan', 'name' => 'Jenis Kerajinan']),
        ]);

        $report = $this->apply();

        $this->assertSame(1, $report['counts']['kuliner']['record']['skipped']);
        $this->assertSame(1, $report['counts']['kuliner']['product']['skipped']);
        $this->assertSame(1, $report['counts']['kerajinan']['record']['skipped']);
        $this->assertDatabaseCount('umkms', 1);
        $this->assertDatabaseCount('umkm_products', 0);
    }

    public function test_mislabeled_image_and_path_traversal_references_are_invalid(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $image = 'images/invalid.png';
        $this->package([$this->business(['images' => [$image, 'images/../../.env', 'C:\\somewhere.png']])], [$image => 'not PNG']);

        $report = $this->apply(['--copy-approved-photos' => true]);

        $this->assertSame(3, $report['counts']['kuliner']['photo']['invalid']);
        $this->assertDatabaseCount('umkm_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-uploads'));
    }

    public function test_manifest_traversal_and_tampering_fail_before_apply(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $folder = $this->package([$this->business()]);
        $plan = $this->report();
        File::append($folder.'/manifest.sha256', str_repeat('a', 64)."  images/../escape.png\n");

        $this->artisan('app:import-catalog', ['package' => self::PACKAGE, '--apply' => true, '--approve' => $plan['approval']])
            ->expectsOutput('Manifest mengandung path ganda atau terlarang.')->assertExitCode(2);
        $this->assertDatabaseCount('umkms', 0);
    }

    public function test_apply_rejects_missing_or_stale_approval(): void
    {
        $category = Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $this->package([$this->business()]);
        $plan = $this->report();

        $this->artisan('app:import-catalog', ['package' => self::PACKAGE, '--apply' => true])->assertExitCode(2);
        $category->update(['is_active' => false]);
        $this->artisan('app:import-catalog', ['package' => self::PACKAGE, '--apply' => true, '--approve' => $plan['approval']])
            ->expectsOutput('Rencana berubah atau persetujuan salah. Jalankan dry run lagi.')->assertExitCode(2);

        $this->assertDatabaseCount('umkms', 0);
    }

    public function test_unapproved_photos_remain_in_source_even_if_copy_is_requested(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $photo = 'images/unapproved.png';
        $this->package([$this->business(['images' => [$photo], 'menu_items' => [$this->menu(['image' => $photo])]])], [$photo => $this->png()], 'unverified');

        $report = $this->apply(['--copy-approved-photos' => true]);

        $this->assertSame(2, $report['counts']['kuliner']['photo']['skipped']);
        $this->assertDatabaseCount('umkm_images', 0);
        $this->assertNull(UmkmProduct::sole()->photo_path);
        Storage::disk('local')->assertExists(self::PACKAGE.'/'.$photo);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_manifest_approval_cannot_attach_photos_and_drafts_are_excluded_from_web_and_bino(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $photo = 'images/approved.png';
        $this->package([$this->business(['images' => [$photo], 'menu_items' => [$this->menu(['image' => $photo])]])], [$photo => $this->png()]);

        $report = $this->apply(['--copy-approved-photos' => true]);

        $record = Umkm::sole();
        $product = $record->products()->sole();
        $this->assertSame(2, $report['counts']['kuliner']['photo']['skipped']);
        $this->assertDatabaseCount('umkm_images', 0);
        $this->assertNull($product->photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-uploads'));
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get(route('umkm.show', $record->slug))->assertNotFound();
        $this->get(route('product-image.show', $product))->assertNotFound();
        $this->assertFalse(app(BinoCatalog::class)->businesses()->exists());
    }

    public function test_transaction_failure_removes_only_files_written_by_the_batch(): void
    {
        Category::factory()->create(['type' => 'umkm', 'slug' => 'kuliner']);
        $photo = 'images/rollback.png';
        $this->package([$this->business(['images' => [$photo], 'menu_items' => [$this->menu(['image' => $photo])]])], [$photo => $this->png()]);
        Storage::disk('local')->put('catalog-uploads/preserved.png', $this->png());
        $options = ['--copy-approved-photos' => true];
        $plan = $this->report($options);
        UmkmProduct::creating(static function (): never {
            throw new RuntimeException('Simulated database write failure');
        });

        $this->artisan('app:import-catalog', ['package' => self::PACKAGE, '--apply' => true, '--approve' => $plan['approval']] + $options)->assertFailed();

        $this->assertDatabaseCount('umkms', 0);
        $this->assertDatabaseCount('umkm_images', 0);
        $this->assertDatabaseCount('umkm_products', 0);
        $this->assertSame(['catalog-uploads/preserved.png'], Storage::disk('local')->allFiles('catalog-uploads'));
        Storage::disk('local')->assertExists(self::PACKAGE.'/'.$photo);
    }

    private function report(array $options = []): array
    {
        $exit = Artisan::call('app:import-catalog', ['package' => self::PACKAGE, '--json' => true, '--no-interaction' => true] + $options);
        $output = Artisan::output();
        $this->assertSame(0, $exit, $output);

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function apply(array $options = []): array
    {
        $report = $this->report($options);

        return $this->report($options + ['--apply' => true, '--approve' => $report['approval']]);
    }

    private function package(array $records, array $images = [], string $rights = 'approved'): string
    {
        $temporary = storage_path('framework/testing/import-'.Str::uuid());
        $this->app->useStoragePath($temporary);
        config(['filesystems.disks.local.root' => storage_path('app/private'), 'filesystems.disks.public.root' => storage_path('app/public')]);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($temporary));
        $folder = storage_path('app/private/'.self::PACKAGE);
        File::ensureDirectoryExists($folder);
        $files = [];
        $assets = [];
        foreach ($images as $path => $contents) {
            File::ensureDirectoryExists(dirname($folder.'/'.$path));
            File::put($folder.'/'.$path, $contents);
            $hash = hash('sha256', $contents);
            $files[] = $hash.'  '.$path;
            $assets[] = ['path' => $path, 'sha256' => $hash, 'width' => 1, 'height' => 1, 'bytes' => strlen($contents), 'rights_status' => $rights];
        }
        $json = json_encode(['format_version' => 1, 'records' => $records, 'assets' => $assets], JSON_THROW_ON_ERROR);
        File::put($folder.'/catalog.json', $json);
        File::put($folder.'/manifest.sha256', implode("\n", [...$files, hash('sha256', $json).'  catalog.json'])."\n");

        return $folder;
    }

    private function business(array $overrides = []): array
    {
        return $overrides + [
            'source_id' => 'kuliner-01', 'category_source' => 'kuliner', 'name' => 'Warung Uji',
            'description' => 'Deskripsi dari sumber uji.', 'address' => 'Jalan Uji, Kec. Sumedang Sel.', 'status_requested' => 'draft',
            'images' => [], 'menu_items' => [],
        ];
    }

    private function menu(array $overrides = []): array
    {
        return $overrides + ['name' => 'Menu Uji', 'price_idr' => 29000, 'unit' => 'porsi', 'kind' => 'food'];
    }

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRBsAAAAASUVORK5CYII=');
    }
}

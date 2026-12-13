<?php

namespace Tests\Feature;

use App\CatalogPhotoImport;
use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\BuildsCatalogPublication;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CatalogPublicationTest extends TestCase
{
    use BuildsCatalogPublication, UsesIsolatedDatabase;

    public function test_bulk_release_requires_verification_and_preserves_unconfirmed_availability_and_drafts(): void
    {
        [$business, $meal, $drink, $source] = $this->culinaryDrafts();
        $cireng = Umkm::factory()->for($business->category)->create(['name' => 'Warung Cireng', 'slug' => 'warung-cireng']);
        $demo = Umkm::factory()->for($business->category)->create(['name' => 'Demo Oleh Oleh', 'slug' => 'demo-oleh-oleh']);
        $owned = Umkm::factory()->for($business->category)->create(['name' => 'Warung Jaya', 'slug' => 'warung-jaya', 'owner_id' => User::factory()->create()->id]);
        $this->writePhotoPackage([
            $source,
            ['source_id' => 'kuliner-02', 'category_source' => 'kuliner', 'name' => $cireng->name, 'address' => $cireng->address],
            ['source_id' => 'kuliner-03', 'category_source' => 'kuliner', 'name' => $demo->name, 'address' => $demo->address],
            ['source_id' => 'kuliner-04', 'category_source' => 'kuliner', 'name' => $owned->name, 'address' => $owned->address],
        ], []);
        $plan = $this->publicationReport();
        $this->assertSame('menunggu_verifikasi', $plan['rows']['kuliner-01']['status']);
        $this->assertSame('harga_atau_satuan_sumber_belum_lengkap', $plan['rows']['kuliner-01#3']['status']);

        $verification = $this->culinaryVerification();
        foreach (['kuliner-02', 'kuliner-03', 'kuliner-04'] as $ref) {
            $verification[$ref] = ['evidence' => 'Fixture dengan konfirmasi.'];
        }
        $this->writeVerification($verification);
        $plan = $this->publicationReport(['--verify' => 'verifikasi.json']);
        $this->assertSame(3, $plan['counts']['ready']);
        $this->assertSame('draft', $business->fresh()->status);

        $applied = $this->applyPublication($plan['approval']);

        $this->assertSame(['kuliner-01', 'kuliner-01#1', 'kuliner-01#2'], $applied['applied']);
        $this->assertFalse($meal->fresh()->is_available);
        $this->assertTrue($drink->fresh()->is_available);
        $this->assertSame(24000, $meal->fresh()->price_rupiah);
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText('Nasi Timbel')->assertSeeText('Tidak tersedia');
        foreach ([$cireng, $demo, $owned] as $held) {
            $this->assertSame('draft', $held->fresh()->status);
        }
        $this->assertSame([], $this->applyPublication($this->publicationReport(['--verify' => 'verifikasi.json'])['approval'])['applied']);
    }

    public function test_stale_approval_and_unverified_previously_published_products_block_a_draft_business(): void
    {
        [$business, $meal, $drink] = $this->culinaryDrafts();
        $this->writeVerification($this->culinaryVerification());
        $plan = $this->publicationReport(['--verify' => 'verifikasi.json']);
        $drink->update(['price_rupiah' => 8500]);

        $this->artisan('app:publish-catalog', [
            '--batch' => [self::BATCH], '--verify' => 'verifikasi.json', '--journal' => 'publikasi.json', '--apply' => true, '--approve' => $plan['approval'],
        ])->expectsOutput('Rencana berubah. Jalankan dry run lagi.')->assertExitCode(2);
        $this->assertSame('harga_satuan_atau_jenis_berbeda', $this->publicationReport(['--verify' => 'verifikasi.json'])['rows']['kuliner-01#2']['status']);
        $this->assertSame('draft', $business->fresh()->status);
        $this->assertFileDoesNotExist(storage_path('app/private/publikasi.json'));

        $meal->update(['status' => 'published']);
        $held = $this->publicationReport(['--verify' => 'verifikasi.json']);

        $this->assertSame('produk_terbit_akan_ikut_terbuka', $held['rows']['kuliner-01']['status']);
        $this->assertArrayNotHasKey('ready', $held['counts']);
        $this->get(route('umkm.show', $business->slug))->assertNotFound();
    }

    public function test_signed_rollback_checks_for_edits_and_restores_only_the_batch_once(): void
    {
        [$business, $meal, $drink] = $this->culinaryDrafts();
        $this->writeVerification($this->culinaryVerification());
        $this->applyPublication($this->publicationReport(['--verify' => 'verifikasi.json'])['approval']);
        $options = ['--rollback' => true, '--journal' => 'publikasi.json'];
        $other = UmkmProduct::factory()->for($business)->create(['status' => 'published']);
        $held = $this->publicationReport($options);

        $this->assertSame('conflict', $held['rows']['kuliner-01']['status']);
        $this->artisan('app:publish-catalog', $options + ['--apply' => true, '--approve' => $held['approval']])->assertExitCode(2);
        $this->assertSame('published', $meal->fresh()->status);
        $other->update(['status' => 'draft']);
        $plan = $this->publicationReport($options);
        $this->assertSame(['rollback' => 3], $plan['counts']);

        $rollback = $this->publicationReport($options + ['--apply' => true, '--approve' => $plan['approval']]);

        $this->assertCount(3, $rollback['applied']);
        $this->assertNull($business->fresh()->published_at);
        $this->assertSame('draft', $drink->fresh()->status);
        $this->assertTrue($meal->fresh()->is_available);
        $this->assertSame(['restored' => 3], $this->publicationReport($options)['counts']);
    }

    public function test_journal_failure_reverts_publication_and_tampered_journal_cannot_be_used(): void
    {
        [$business, $meal] = $this->culinaryDrafts();
        $this->writeVerification($this->culinaryVerification());
        $plan = $this->publicationReport(['--verify' => 'verifikasi.json']);
        $this->artisan('app:publish-catalog', [
            '--batch' => [self::BATCH], '--verify' => 'verifikasi.json', '--journal' => 'verifikasi.json', '--apply' => true, '--approve' => $plan['approval'],
        ])->assertExitCode(2);
        $this->assertSame('draft', $business->fresh()->status);
        $this->assertSame('draft', $meal->fresh()->status);

        $this->applyPublication($plan['approval']);
        $path = storage_path('app/private/publikasi.json');
        $journal = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        $journal['payload'] .= ' ';
        File::put($path, json_encode($journal, JSON_THROW_ON_ERROR));

        $this->artisan('app:publish-catalog', ['--rollback' => true, '--journal' => 'publikasi.json'])
            ->expectsOutput('Tanda tangan jurnal tidak valid.')->assertExitCode(2);
        $this->assertSame('published', $meal->fresh()->status);
    }

    public function test_bulk_photo_mode_combines_batches_and_keeps_pending_sources_private(): void
    {
        [$business] = $this->culinaryDrafts([self::PHOTO => $this->png(), 'images/internet.png' => $this->png()]);
        $category = Category::factory()->destination()->create(['slug' => 'wisata-alam']);
        $destination = Destination::factory()->for($category)->create(['name' => 'Curug Tanjung', 'slug' => 'curug-tanjung']);
        $otherBatch = 'destination-photo-fixture';
        $this->writePhotoPackage([[
            'source_id' => 'wisata-01', 'category_source' => 'wisata', 'name' => $destination->name, 'address' => $destination->address,
            'images' => [self::PHOTO],
        ]], [self::PHOTO => $this->png()], $otherBatch);
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = $this->reviewId();
        $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Dokumentasi milik kelompok.'))->assertRedirect();
        $options = ['--photos' => true, '--batch' => [self::BATCH, $otherBatch.':wisata-alam']];

        $plan = $this->publicationReport($options);

        $this->assertSame(['kuliner' => ['attach' => 1, 'awaiting_rights' => 1], 'wisata-alam' => ['awaiting_rights' => 1]], $plan['counts']);
        $this->assertSame(0, $business->images()->count());
        $report = $this->publicationReport($options + ['--apply' => true, '--approve' => $plan['approval']]);
        $this->assertCount(1, $report['applied']);
        $this->assertSame(1, $business->images()->count());
        $this->assertSame(0, $destination->images()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(1, $this->publicationReport($options)['counts']['kuliner']['attached']);

        $this->writeVerification($this->culinaryVerification() + ['wisata-01' => ['evidence' => 'Identitas lokasi diverifikasi.']]);
        $publishOptions = ['--batch' => $options['--batch'], '--verify' => 'verifikasi.json'];
        $publish = $this->publicationReport($publishOptions);
        $this->assertSame(4, $publish['counts']['ready']);
        $this->applyPublication($publish['approval'], $publishOptions);
        $this->get(route('catalog-image.show', ['umkm', $business->images()->sole()]))->assertOk();
        $this->get(route('wisata.show', $destination->slug))->assertOk()->assertSeeText('Foto belum tersedia');
    }

    public function test_existing_public_or_unreviewed_upload_holds_the_record_without_removing_it(): void
    {
        [$business] = $this->culinaryDrafts();
        $path = 'catalog-uploads/00000000-0000-4000-8000-000000000001.png';
        Storage::disk('local')->put($path, $this->png());
        $business->images()->create(['disk' => 'local', 'path' => $path]);
        $this->writeVerification($this->culinaryVerification());

        $plan = $this->publicationReport(['--verify' => 'verifikasi.json']);

        $this->assertSame('foto_existing_belum_terverifikasi', $plan['rows']['kuliner-01']['status']);
        $this->assertArrayNotHasKey('ready', $plan['counts']);
        Storage::disk('local')->assertExists($path);
        $this->assertSame(1, $business->images()->count());
    }

    public function test_failure_in_second_photo_batch_rolls_back_the_first_batch_and_new_files(): void
    {
        [$business] = $this->culinaryDrafts([self::PHOTO => $this->png()]);
        $category = Category::factory()->destination()->create(['slug' => 'wisata-alam']);
        $destination = Destination::factory()->for($category)->create(['name' => 'Curug Cempaka', 'slug' => 'curug-cempaka']);
        $otherBatch = 'destination-photo-fixture';
        $this->writePhotoPackage([[
            'source_id' => 'wisata-01', 'category_source' => 'wisata', 'name' => $destination->name,
            'address' => $destination->address, 'images' => [self::PHOTO],
        ]], [self::PHOTO => $this->png()], $otherBatch);
        $this->applyPhotoPlan();
        $import = app(CatalogPhotoImport::class);
        $register = $import->run($otherBatch, 'wisata-alam', false, null);
        $import->run($otherBatch, 'wisata-alam', false, $register['approval']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (DB::table(CatalogPhotoImport::TABLE)->pluck('id') as $id) {
            $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Dokumentasi milik kelompok.'))->assertRedirect();
        }
        DestinationImage::creating(static function (): never {
            throw new RuntimeException('Simulated second batch failure');
        });
        $options = ['--photos' => true, '--batch' => [self::BATCH, $otherBatch.':wisata-alam']];
        $plan = $this->publicationReport($options);
        $this->assertSame(['kuliner' => ['attach' => 1], 'wisata-alam' => ['attach' => 1]], $plan['counts']);

        $this->artisan('app:publish-catalog', $options + ['--apply' => true, '--approve' => $plan['approval']])->assertFailed();

        $this->assertSame(0, $business->images()->count());
        $this->assertSame(0, $destination->images()->count());
        $this->assertSame(0, DB::table(CatalogPhotoImport::TABLE)->whereNotNull('attached_path')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-uploads'));
    }
}

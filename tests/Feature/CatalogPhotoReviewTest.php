<?php

namespace Tests\Feature;

use App\CatalogPhotoImport;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\BuildsCatalogPhotoPackage;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CatalogPhotoReviewTest extends TestCase
{
    use BuildsCatalogPhotoPackage, UsesIsolatedDatabase;

    public function test_guest_and_non_admin_cannot_access_photo_review_or_approval(): void
    {
        $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $id = $this->reviewId();
        $pages = [
            route('admin.catalog-photo-reviews.index'),
            route('admin.catalog-photo-reviews.show', $id),
            route('admin.catalog-photo-reviews.preview', $id),
        ];
        foreach ($pages as $url) {
            $this->get($url)->assertRedirectToRoute('admin.login');
        }
        foreach (['user', 'mitra'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($pages as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->post(route('admin.catalog-photo-reviews.approve', $id))->assertForbidden();
            $this->post(route('admin.catalog-photo-reviews.withdraw', $id))->assertForbidden();
        }
        $this->get('/storage/'.self::BATCH.'/'.self::PHOTO)->assertNotFound();
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['id' => $id, 'approved_at' => null]);
    }

    public function test_preview_serves_only_the_registered_bytes_and_missing_or_changed_photos_return_404(): void
    {
        $business = $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = $this->reviewId();
        $preview = route('admin.catalog-photo-reviews.preview', $id);

        $this->get(route('admin.catalog-photo-reviews.index'))->assertOk()->assertSeeText(self::PHOTO);
        $this->get($preview)->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertContent($this->png());
        $this->get(route('admin.catalog-photo-reviews.preview', 'tidak-valid'))->assertNotFound();

        $this->writePhotoPackage([$this->businessSource($business)], [self::PHOTO => $this->png().'changed']);

        $this->get($preview)->assertNotFound();
        $this->assertSame(['checksum_changed' => 1], $this->photoReport()['counts']);
        $this->from(route('admin.catalog-photo-reviews.show', $id))
            ->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Izin internal.'))
            ->assertSessionHasErrors('rights_evidence');
    }

    public function test_private_photo_package_cannot_be_reviewed_from_the_public_disk_root(): void
    {
        $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = $this->reviewId();
        config(['filesystems.disks.public.root' => storage_path('app/private/'.self::BATCH)]);

        $this->get(route('admin.catalog-photo-reviews.preview', $id))->assertNotFound();
        $this->artisan('app:review-catalog-photos', ['package' => self::BATCH])
            ->expectsOutput('Folder foto terhubung ke penyimpanan publik.')->assertExitCode(2);
    }

    public function test_approval_requires_valid_evidence_and_can_be_withdrawn_before_attachment(): void
    {
        $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $id = $this->reviewId();
        $detail = route('admin.catalog-photo-reviews.show', $id);
        $approval = route('admin.catalog-photo-reviews.approve', $id);
        $fields = $this->approvalFields($id, 'internet', '<script>bukti privat</script>');

        $this->postJson($approval, ['origin' => 'unknown', 'rights_evidence' => '', 'confirmed' => '0'] + $fields)
            ->assertUnprocessable()->assertJsonValidationErrors(['origin', 'rights_evidence', 'confirmed']);
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['id' => $id, 'approved_at' => null]);

        $this->post($approval, $fields)->assertRedirect($detail);
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['id' => $id, 'approved_by' => $admin->id, 'origin' => 'internet']);
        $this->get($detail)->assertSee('<script>bukti privat</script>')->assertDontSee('<script>bukti privat</script>', false);
        $this->post($approval, $fields)->assertConflict();

        $plan = $this->photoReport(['--attach' => true]);
        $this->post(route('admin.catalog-photo-reviews.withdraw', $id), $this->approvalFields($id, 'internet', 'Izin.'))
            ->assertRedirect($detail);
        $this->artisan('app:review-catalog-photos', [
            'package' => self::BATCH, '--attach' => true, '--apply' => true, '--approve' => $plan['approval'],
        ])->assertExitCode(2);
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['id' => $id, 'approved_by' => null, 'approved_at' => null, 'attached_path' => null]);
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-uploads'));
    }

    public function test_only_approved_photos_attach_to_existing_drafts_and_publication_uses_existing_media_routes(): void
    {
        $business = $this->existingBusinessPackage();
        $product = UmkmProduct::factory()->for($business)->create(['name' => 'Menu Uji', 'price_rupiah' => 23500]);
        $destination = Destination::factory()->for(Category::factory()->destination()->create(['slug' => 'wisata-alam']))->create([
            'name' => 'Wisata Uji', 'slug' => 'wisata-uji',
        ]);
        $this->writePhotoPackage([
            $this->businessSource($business) + ['menu_items' => [['name' => 'Menu Uji', 'image' => 'images/menu.png']]],
            [
                'source_id' => 'wisata-01', 'category_source' => 'wisata', 'proposed_category_slug' => 'wisata-alam',
                'name' => $destination->name, 'address' => $destination->address, 'images' => ['images/wisata.png', 'images/ditahan.png'],
            ],
        ], array_fill_keys([self::PHOTO, 'images/menu.png', 'images/wisata.png', 'images/ditahan.png'], $this->png()));

        $this->assertSame(['register' => 4], $this->photoReport()['counts']);
        $this->assertDatabaseCount(CatalogPhotoImport::TABLE, 0);
        $this->applyPhotoPlan();
        $this->assertSame(['awaiting_rights' => 4], $this->photoReport(['--attach' => true])['counts']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([self::PHOTO => 'team', 'images/menu.png' => 'ai', 'images/wisata.png' => 'ai'] as $path => $origin) {
            $id = $this->reviewId($path);
            $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, $origin, 'Izin untuk katalog.'))->assertRedirect();
        }
        $before = Storage::disk('local')->allFiles();
        $this->assertSame(['attach' => 3, 'awaiting_rights' => 1], $this->photoReport(['--attach' => true])['counts']);
        $this->assertSame($before, Storage::disk('local')->allFiles());

        $applied = $this->applyPhotoPlan(['--attach' => true]);

        $this->assertCount(3, $applied['applied']);
        $businessImage = $business->images()->sole();
        $destinationImage = $destination->images()->sole();
        $product->refresh();
        $this->assertSame('Ilustrasi AI', $destinationImage->caption);
        $this->assertSame('Ilustrasi AI', $product->photo_caption);
        $this->assertSame(23500, $product->price_rupiah);
        $this->assertNull($businessImage->caption);
        foreach ([$businessImage->path, $destinationImage->path, $product->photo_path] as $path) {
            $this->assertSame($this->png(), Storage::disk('local')->get($path));
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(['attached' => 3, 'awaiting_rights' => 1], $this->applyPhotoPlan(['--attach' => true])['counts']);
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['asset_path' => 'images/ditahan.png', 'attached_path' => null]);
        $this->assertDatabaseCount('umkms', 1);
        $this->assertDatabaseCount('destinations', 1);
        $this->assertDatabaseCount('umkm_products', 1);

        $media = [
            route('catalog-image.show', ['umkm', $businessImage]),
            route('catalog-image.show', ['wisata', $destinationImage]),
            route('product-image.show', $product),
        ];
        foreach ($media as $url) {
            $this->get($url)->assertNotFound();
        }
        $business->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $destination->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $product->forceFill(['status' => 'published'])->save();
        foreach ($media as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('wisata.show', $destination->slug))->assertOk()->assertSeeText('Ilustrasi AI');
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText('Ilustrasi AI');
    }

    public function test_changed_mapping_and_non_draft_targets_are_excluded_from_attachment(): void
    {
        $record = $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = $this->reviewId();
        $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Izin kelompok.'))->assertRedirect();

        $record->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $this->assertSame(['target_not_draft' => 1], $this->photoReport(['--attach' => true])['counts']);

        $record->update(['address' => 'Alamat lain']);
        $this->assertSame(['approved_mapping_changed' => 1], $this->applyPhotoPlan(['--attach' => true])['counts']);
        $this->assertDatabaseCount('umkm_images', 0);
    }

    public function test_attachment_skips_duplicate_gallery_bytes_and_keeps_existing_product_photo(): void
    {
        $business = $this->existingBusinessPackage();
        $product = UmkmProduct::factory()->for($business)->create(['name' => 'Menu Uji']);
        $path = 'catalog-uploads/00000000-0000-4000-8000-000000000001.png';
        Storage::disk('local')->put($path, $this->png());
        $business->images()->create(['disk' => 'local', 'path' => $path, 'sort_order' => 0]);
        $product->forceFill(['photo_path' => $path])->save();
        $this->writePhotoPackage([$this->businessSource($business) + [
            'menu_items' => [['name' => 'Menu Uji', 'image' => 'images/menu.png']],
        ]], array_fill_keys([self::PHOTO, 'images/menu.png'], $this->png()));
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([self::PHOTO, 'images/menu.png'] as $photo) {
            $id = $this->reviewId($photo);
            $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Izin kelompok.'))->assertRedirect();
        }

        $report = $this->applyPhotoPlan(['--attach' => true]);

        $this->assertSame(['duplicate_image' => 1, 'product_photo_exists' => 1], $report['counts']);
        $this->assertSame([], $report['applied']);
        $this->assertSame($path, $product->fresh()->photo_path);
        $this->assertSame([$path], Storage::disk('local')->allFiles('catalog-uploads'));
    }

    public function test_attachment_preserves_a_full_gallery(): void
    {
        $business = $this->existingBusinessPackage();
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = $this->reviewId();
        $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Izin kelompok.'))->assertRedirect();
        for ($position = 0; $position < 12; $position++) {
            $business->images()->create(['disk' => 'public', 'path' => 'fixture-'.$position.'.png', 'sort_order' => $position]);
        }

        $report = $this->applyPhotoPlan(['--attach' => true]);

        $this->assertSame(['gallery_full' => 1], $report['counts']);
        $this->assertSame([], $report['applied']);
        $this->assertSame(12, $business->images()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-uploads'));
    }

    public function test_failed_attachment_rolls_back_catalog_and_cleans_only_new_files(): void
    {
        $business = $this->existingBusinessPackage();
        UmkmProduct::factory()->for($business)->create(['name' => 'Menu Uji']);
        Storage::disk('local')->put('catalog-uploads/preserved.png', $this->png());
        $this->writePhotoPackage([$this->businessSource($business) + [
            'menu_items' => [['name' => 'Menu Uji', 'image' => 'images/menu.png']],
        ]], array_fill_keys([self::PHOTO, 'images/menu.png'], $this->png()));
        $this->applyPhotoPlan();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([self::PHOTO, 'images/menu.png'] as $photo) {
            $id = $this->reviewId($photo);
            $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'team', 'Izin kelompok.'))->assertRedirect();
        }
        UmkmProduct::updating(static function (): never {
            throw new RuntimeException('Simulated database failure');
        });
        $options = ['--attach' => true];
        $plan = $this->photoReport($options);
        $before = Storage::disk('local')->allFiles();

        $this->artisan('app:review-catalog-photos', [
            'package' => self::BATCH, '--apply' => true, '--approve' => $plan['approval'],
        ] + $options)->assertFailed();

        $this->assertDatabaseCount('umkm_images', 0);
        $this->assertDatabaseHas('umkm_products', ['photo_path' => null]);
        $this->assertSame(2, DB::table(CatalogPhotoImport::TABLE)->whereNull('attached_path')->count());
        $this->assertSame($before, Storage::disk('local')->allFiles());
    }

    private function existingBusinessPackage(): Umkm
    {
        $this->isolatePhotoStorage();
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create(['name' => 'Warung Uji', 'slug' => 'warung-uji']);
        $this->writePhotoPackage([$this->businessSource($business)], [self::PHOTO => $this->png()]);

        return $business;
    }

    private function businessSource(Umkm $business): array
    {
        return [
            'source_id' => 'kuliner-01', 'category_source' => 'kuliner', 'name' => $business->name,
            'address' => $business->address, 'images' => [self::PHOTO],
        ];
    }
}

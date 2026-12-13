<?php

namespace Tests\MySql;

use App\CatalogPhotoImport;
use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsCatalogPhotoPackage;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlCatalogPhotoReviewTest extends MySqlTestCase
{
    use BuildsCatalogPhotoPackage, UsesMySqlSchema;

    public function test_registered_rights_are_applied_once_to_existing_product_on_guarded_mariadb(): void
    {
        $this->isolatePhotoStorage();
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create(['name' => 'Kedai Foto QA', 'slug' => 'kedai-foto-qa']);
        $product = UmkmProduct::factory()->for($business)->create(['name' => 'Menu Foto QA', 'price_rupiah' => 12345]);
        $this->writePhotoPackage([[
            'source_id' => 'kuliner-qa', 'category_source' => 'kuliner', 'name' => $business->name, 'address' => $business->address,
            'menu_items' => [['name' => $product->name, 'image' => self::PHOTO]],
        ]], [self::PHOTO => $this->png()]);
        $this->applyPhotoPlan();
        $this->assertSame(['awaiting_rights' => 1], $this->photoReport(['--attach' => true])['counts']);

        $administrator = User::factory()->create(['role' => 'admin']);
        $this->actingAs($administrator);
        $id = $this->reviewId();
        $this->post(route('admin.catalog-photo-reviews.approve', $id), $this->approvalFields($id, 'ai', 'Rujukan pembuatan ilustrasi QA.'))->assertRedirect();

        $report = $this->applyPhotoPlan(['--attach' => true]);

        $this->assertSame(['attach' => 1], $report['counts']);
        $path = $report['applied'][0]['private_path'];
        $this->assertDatabaseHas(CatalogPhotoImport::TABLE, ['id' => $id, 'target_id' => $product->id, 'approved_by' => $administrator->id, 'attached_path' => $path]);
        $this->assertDatabaseHas('umkm_products', ['id' => $product->id, 'photo_path' => $path, 'price_rupiah' => 12345, 'photo_caption' => 'Ilustrasi AI']);
        $this->assertSame($this->png(), Storage::disk('local')->get($path));
        $this->get(route('product-image.show', $product))->assertNotFound();
        $this->assertSame(['attached' => 1], $this->applyPhotoPlan(['--attach' => true])['counts']);
        $this->assertSame([$path], Storage::disk('local')->allFiles('catalog-uploads'));
    }
}

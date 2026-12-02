<?php

namespace Tests\MySql;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\User;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlAdminCatalogTest extends MySqlTestCase
{
    use UsesMySqlSchema;

    public function test_guarded_mysql_admin_writes_publication_and_literal_search_with_schema_constraints(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $fields = [
            'name' => 'Kedai 100%_Uji', 'slug' => 'kedai-uji', 'category_id' => $category->id,
            'description' => 'Fixture QA', 'address' => 'Alamat QA', 'district' => 'Kecamatan QA',
            'status' => 'published', 'latitude' => '-6.8765432', 'longitude' => '107.1234567',
        ];
        $this->post(route('admin.umkms.store', ['category' => 'kuliner']), $fields)->assertRedirect();
        $business = Umkm::query()->where('slug', 'kedai-uji')->sole();
        $this->assertNotNull($business->published_at);
        $this->assertNull($business->owner_id);
        Umkm::factory()->for($category)->create(['name' => 'Kedai 100XAUji']);

        $this->get(route('admin.umkms.index', ['category' => 'kuliner', 'q' => '100%_Uji']))
            ->assertOk()->assertSeeText('Kedai 100%_Uji')->assertDontSeeText('Kedai 100XAUji');
        $this->get(route('umkm.show', $business->slug))->assertOk();
        $this->delete(route('admin.umkms.destroy', $business))->assertRedirect();
        $this->assertSoftDeleted($business);
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('category');
        $this->assertModelExists($category);
        $this->get(route('umkm.show', $business->slug))->assertNotFound();
    }
}

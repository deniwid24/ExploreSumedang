<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use Database\Seeders\UmkmSeeder;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class UmkmSeederTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_demo_seeder_is_repeatable_and_preserves_existing_or_deleted_rows(): void
    {
        $original = Umkm::factory()->create(['slug' => 'demo-umkm-kuliner']);
        $category = Category::factory()->umkm()->create([
            'slug' => 'demo-umkm-kategori-kuliner', 'name' => 'Kategori Pengelola',
        ]);

        $this->seed(UmkmSeeder::class);
        $deleted = Umkm::query()->where('slug', 'demo-umkm-kudapan')->firstOrFail();
        $deleted->delete();
        $this->seed(UmkmSeeder::class);

        $this->assertSame('Kategori Pengelola', $category->fresh()->name);
        $this->assertSame('draft', $original->fresh()->status);
        $this->assertSame($original->name, $original->fresh()->name);
        $this->assertSoftDeleted($deleted);
        $this->assertDatabaseCount('umkms', 3);
        $this->assertDatabaseCount('categories', 3);
        $this->get(route('umkm.show', 'demo-umkm-kerajinan'))->assertOk()->assertSee('Data contoh')
            ->assertDontSee('Hubungi via WhatsApp')->assertDontSee('Lihat di Google Maps');
    }

    public function test_demo_seeder_skips_a_category_slug_owned_by_another_type(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'demo-umkm-kategori-kuliner']);

        $this->seed(UmkmSeeder::class);

        $this->assertSame('destination', $category->fresh()->type);
        $this->assertDatabaseMissing('umkms', ['slug' => 'demo-umkm-kuliner']);
        $this->assertDatabaseHas('umkms', ['slug' => 'demo-umkm-kerajinan']);
    }
}

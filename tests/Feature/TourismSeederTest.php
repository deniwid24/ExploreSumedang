<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DestinationSeeder;
use Illuminate\Support\Carbon;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class TourismSeederTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_demo_seeders_are_repeatable_without_overwriting_existing_records(): void
    {
        $this->travelTo(Carbon::parse('2026-11-17 12:00:00'));
        $existingCategory = Category::factory()->destination()->create(['slug' => 'kategori-pengelola']);
        $existingDestination = Destination::factory()->for($existingCategory)->create(['slug' => 'wisata-pengelola', 'name' => 'Data Pengelola']);
        $this->seed(DestinationSeeder::class);
        $example = Destination::where('slug', 'demo-wisata-perbukitan')->firstOrFail();
        $example->name = 'Nama Disunting Pengelola';
        $example->description = 'Uraian disunting pengelola.';
        $example->save();
        $category = Category::where('slug', 'demo-alam')->firstOrFail();
        $category->name = 'Kategori Disunting Pengelola';
        $category->save();
        $beforeDestination = $example->fresh()->getAttributes();
        $beforeCategory = $category->fresh()->getAttributes();

        $this->seed(DestinationSeeder::class);

        $this->assertDatabaseCount('categories', 3);
        $this->assertDatabaseCount('destinations', 4);
        $this->assertSame($beforeDestination, $example->fresh()->getAttributes());
        $this->assertSame($beforeCategory, $category->fresh()->getAttributes());
        $this->assertSame('Data Pengelola', $existingDestination->fresh()->name);
        $this->assertSame($existingCategory->id, $existingDestination->fresh()->category_id);
    }

    public function test_demo_records_are_clearly_labeled_and_do_not_invent_operational_facts(): void
    {
        $this->seed(DestinationSeeder::class);

        $this->assertDatabaseCount('categories', 2);
        $this->assertDatabaseCount('destinations', 3);
        $this->assertDatabaseCount('destination_images', 0);
        foreach (Destination::all() as $destination) {
            $this->assertStringStartsWith('demo-', $destination->slug);
            $this->assertStringContainsString('Data Contoh', $destination->name);
            $this->assertStringContainsString('Data contoh', $destination->description);
            $this->assertSame('destination', $destination->category->type);
            $this->assertTrue($destination->category->is_active);
            $this->assertNull($destination->ticket_price);
            $this->assertNull($destination->opening_hours);
            $this->assertNull($destination->latitude);
            $this->assertNull($destination->longitude);
            $this->assertSame('published', $destination->status);
            $this->assertNotNull($destination->published_at);
        }
    }

    public function test_rerunning_demo_seeders_does_not_restore_soft_deleted_destinations(): void
    {
        $this->seed(DestinationSeeder::class);
        $example = Destination::where('slug', 'demo-wisata-perbukitan')->firstOrFail();
        $example->delete();

        $this->seed(DestinationSeeder::class);

        $this->assertSame(3, Destination::withTrashed()->count());
        $this->assertSoftDeleted($example);
        $this->assertSame(2, Destination::count());
    }

    public function test_existing_inactive_or_wrong_type_demo_category_is_not_overwritten_or_used(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'demo-alam', 'is_active' => false, 'name' => 'Kategori Milik Pengelola']);
        $before = $category->fresh()->getAttributes();

        $this->seed(DestinationSeeder::class);

        $this->assertSame($before, $category->fresh()->getAttributes());
        $this->assertDatabaseMissing('destinations', ['slug' => 'demo-wisata-perbukitan']);
        $this->assertDatabaseMissing('destinations', ['slug' => 'demo-wisata-tepi-air']);
        $this->assertDatabaseHas('destinations', ['slug' => 'demo-wisata-budaya']);
    }

    public function test_category_seeder_preserves_custom_category_properties_on_rerun(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'demo-budaya', 'name' => 'Budaya Pilihan', 'sort_order' => 99]);
        $original = $category->fresh()->getAttributes();

        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame($original, $category->fresh()->getAttributes());
        $this->assertSame(1, Category::where('slug', 'demo-budaya')->count());
    }
}

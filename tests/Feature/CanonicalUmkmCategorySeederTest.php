<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Database\Seeders\CanonicalUmkmCategorySeeder;
use Database\Seeders\DestinationSeeder;
use Database\Seeders\UmkmSeeder;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CanonicalUmkmCategorySeederTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_it_adds_missing_canonical_categories_and_preserves_existing_categories_and_demo_references(): void
    {
        $this->seed([DestinationSeeder::class, UmkmSeeder::class]);
        $existing = Category::factory()->umkm()->create(['slug' => 'kuliner', 'name' => 'Kuliner Lokal', 'sort_order' => 12]);
        $demoCategories = Category::query()->whereLike('slug', 'demo-%')->orderBy('id')->get()->map->getAttributes()->all();
        $demoDestinations = Destination::query()->orderBy('id')->pluck('category_id', 'id')->all();
        $demoBusinesses = Umkm::query()->orderBy('id')->pluck('category_id', 'id')->all();

        $this->seed(CanonicalUmkmCategorySeeder::class);
        $categoryIds = Category::query()->orderBy('id')->pluck('id', 'slug')->all();
        $this->seed(CanonicalUmkmCategorySeeder::class);

        $this->assertDatabaseCount('categories', 7);
        $this->assertSame($categoryIds, Category::query()->orderBy('id')->pluck('id', 'slug')->all());
        $this->assertSame($demoCategories, Category::query()->whereLike('slug', 'demo-%')->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertSame($demoDestinations, Destination::query()->orderBy('id')->pluck('category_id', 'id')->all());
        $this->assertSame($demoBusinesses, Umkm::query()->orderBy('id')->pluck('category_id', 'id')->all());
        $this->assertDatabaseHas('categories', ['id' => $existing->id, 'name' => 'Kuliner Lokal', 'sort_order' => 12]);
        $this->assertDatabaseHas('categories', ['slug' => 'oleh-oleh', 'type' => 'umkm', 'is_active' => true]);
        $this->assertDatabaseHas('categories', ['slug' => 'kerajinan', 'type' => 'umkm', 'is_active' => true]);
    }

    #[TestWith(['kerajinan', 'destination', true])]
    #[TestWith(['kerajinan', 'umkm', false])]
    #[TestWith(['KERAJINAN', 'umkm', true])]
    public function test_it_rolls_back_all_additions_and_preserves_the_conflicting_category(string $slug, string $type, bool $active): void
    {
        $conflicting = Category::factory()->create(['slug' => $slug, 'type' => $type, 'is_active' => $active]);

        $this->assertThrows(fn () => $this->seed(CanonicalUmkmCategorySeeder::class), RuntimeException::class, 'Kategori kerajinan berkonflik.');

        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseHas('categories', ['id' => $conflicting->id, 'slug' => $slug, 'type' => $type, 'is_active' => $active]);
    }
}

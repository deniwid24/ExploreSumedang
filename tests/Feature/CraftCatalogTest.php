<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\UmkmProduct;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CraftCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_craft_search_only_lists_matching_public_businesses_and_links_to_the_existing_detail(): void
    {
        $this->freezeTime();

        $category = Category::factory()->umkm()->create(['slug' => 'kerajinan', 'name' => 'Kerajinan']);
        $match = Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100% Bambu', 'status' => 'published', 'published_at' => now(),
        ]);
        UmkmImage::factory()->for($match)->create(['path' => 'umkms/craft.webp']);
        Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100 Bambu', 'status' => 'published', 'published_at' => now(),
        ]);
        Umkm::factory()->for($category)->create(['name' => 'Kriya 100% Draf']);
        Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100% Besok', 'status' => 'published', 'published_at' => now()->addDay(),
        ]);
        $deleted = Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100% Dihapus', 'status' => 'published', 'published_at' => now(),
        ]);
        $deleted->delete();
        Umkm::factory()->create([
            'name' => 'Kriya 100% Kategori Lain', 'status' => 'published', 'published_at' => now(),
        ]);

        $detailUrl = route('umkm.show', $match->slug);
        $response = $this->get(route('umkm.index', ['category' => 'kerajinan', 'q' => ' 100% ']))
            ->assertOk()
            ->assertViewIs('catalog.index')
            ->assertViewHas('craftCategoryAvailable', true)
            ->assertSeeText($match->name)
            ->assertSee('/storage/umkms/craft.webp')
            ->assertSee('href="'.$detailUrl.'"', false);

        $this->assertSame(['q' => '100%', 'category' => 'kerajinan'], $response->viewData('filters'));
        $this->assertSame([$match->id], $response->viewData('businesses')->modelKeys());
        $this->get($detailUrl)->assertOk()->assertViewIs('umkm.show')->assertSeeText($match->name);
    }

    public function test_craft_filters_use_actual_public_product_names_location_and_prices(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kerajinan', 'name' => 'Kerajinan']);
        $match = Umkm::factory()->for($category)->create([
            'name' => 'Pengrajin Anyaman', 'district' => 'Rancakalong',
            'status' => 'published', 'published_at' => now(),
        ]);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Tas Pandan', 'price_rupiah' => 75000, 'status' => 'published', 'is_available' => true,
        ]);
        $otherDistrict = Umkm::factory()->for($category)->create([
            'name' => 'Pengrajin Lain', 'district' => 'Cimalaka',
            'status' => 'published', 'published_at' => now(),
        ]);
        UmkmProduct::factory()->for($otherDistrict)->create([
            'name' => 'Topi Pandan', 'price_rupiah' => 75000, 'status' => 'published', 'is_available' => true,
        ]);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Produk Draf Privat', 'price_rupiah' => 1000, 'status' => 'draft', 'is_available' => true,
        ]);

        $response = $this->get(route('umkm.index', [
            'category' => 'kerajinan',
            'q' => 'Tas Pandan',
            'district' => 'Rancakalong',
            'product' => 'Tas Pandan',
            'price_band' => 'above-50000',
            'price_min' => 70000,
            'price_max' => 80000,
        ]))->assertOk()->assertSeeText('Pengrajin Anyaman')->assertDontSeeText('Pengrajin Lain')
            ->assertSee('value="Tas Pandan" selected', false)
            ->assertSee('value="Rancakalong" selected', false)
            ->assertSee('value="above-50000" selected', false)
            ->assertSee('placeholder="Cari produk kerajinan Sumedang..."', false)
            ->assertSeeText('Filter')->assertSeeText('Terapkan Filter')
            ->assertDontSee('name="product_kind"', false)
            ->assertSeeText('Reset Filter');

        $this->assertSame([$match->id], $response->viewData('businesses')->modelKeys());
        $options = $response->viewData('filterOptions');
        $this->assertSame(['Cimalaka', 'Rancakalong'], $options['districts']);
        $this->assertSame(['Tas Pandan', 'Topi Pandan'], $options['products']);
        $this->assertSame(['above-50000'], array_column($options['priceBands'], 'value'));
        $this->assertSame(['min' => 75000, 'max' => 75000], $options['priceRange']);
    }

    #[TestWith([null, false])]
    #[TestWith(['umkm', false])]
    #[TestWith(['destination', true])]
    public function test_missing_inactive_or_wrong_type_craft_category_keeps_an_empty_craft_catalog(?string $type, bool $active): void
    {
        $alias = Category::factory()->umkm()->create(['slug' => 'kerajinan-lokal', 'name' => 'Kerajinan']);
        Umkm::factory()->for($alias)->create(['status' => 'published', 'published_at' => now()]);

        if ($type !== null) {
            $unavailable = Category::factory()->create(['slug' => 'kerajinan', 'type' => $type, 'is_active' => $active]);
            Umkm::factory()->for($unavailable)->create(['status' => 'published', 'published_at' => now()]);
        }

        $url = route('umkm.index', ['category' => 'kerajinan']);
        $result = $this->get($url)->assertOk()->assertViewIs('catalog.index')
            ->assertViewHas('craftCategoryAvailable', false)->assertDontSeeText('Anyaman Cikeruh');
        $this->assertSame(0, $result->viewData('businesses')->total());

        $directory = $this->get(route('kategori.index'))->assertOk()->viewData('catalogCategories');
        $this->assertNull(collect($directory)->firstWhere('key', 'kerajinan')['href']);
    }

    public function test_active_empty_craft_category_does_not_replace_the_general_or_other_category_catalogs(): void
    {
        Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $otherCategory = Category::factory()->umkm()->create(['slug' => 'perdagangan']);
        $business = Umkm::factory()->for($otherCategory)->create(['status' => 'published', 'published_at' => now()]);

        $result = $this->get(route('umkm.index', ['category' => 'kerajinan']))->assertOk()
            ->assertViewIs('catalog.index')->assertViewHas('craftCategoryAvailable', true)
            ->assertSeeText('Filter')
            ->assertSeeText('Belum ada opsi filter yang tersedia')
            ->assertSee('disabled', false);
        $this->assertSame(0, $result->viewData('businesses')->total());

        $this->get(route('umkm.index'))->assertOk()->assertViewIs('catalog.index')->assertSeeText($business->name);
        $this->get(route('umkm.index', ['category' => $otherCategory->slug]))->assertOk()
            ->assertViewIs('catalog.index')->assertSeeText($business->name);
    }

    public function test_craft_search_validation_redirects_back_to_the_craft_catalog(): void
    {
        $this->get(route('umkm.index', ['category' => 'kerajinan', 'q' => ['invalid']]))
            ->assertRedirect(route('umkm.index', ['category' => 'kerajinan']))
            ->assertSessionHasErrors('q');
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_environments_do_not_expose_figma_fixtures(string $environment): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $business = Umkm::factory()->for($category)->create(['status' => 'published', 'published_at' => now()]);
        UmkmImage::factory()->for($business)->create(['path' => 'umkms/craft.webp']);
        $this->app->instance('env', $environment);

        $this->get(route('umkm.index', ['category' => 'kerajinan', 'preview' => 'figma']))->assertOk()
            ->assertSeeText($business->name)
            ->assertSee('/storage/umkms/craft.webp')
            ->assertDontSeeText('Anyaman Cikeruh')
            ->assertDontSeeText('Rumah Batik Kasumedangan')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_explicit_figma_preview_is_available_without_caching_in_development(string $environment): void
    {
        $this->app->instance('env', $environment);

        $this->get(route('umkm.index', ['category' => 'kerajinan', 'preview' => 'figma']))->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertSee('data:image/webp;base64,', false)
            ->assertSeeTextInOrder(['Anyaman Cikeruh', 'Rumah Batik Kasumedangan', 'Galeri Tas Pandan Rancakalong']);

        $this->get(route('umkm.index', ['category' => 'kerajinan', 'preview' => 'figma', 'q' => 'Anyaman']))
            ->assertOk()->assertDontSeeText('Anyaman Cikeruh');
    }
}

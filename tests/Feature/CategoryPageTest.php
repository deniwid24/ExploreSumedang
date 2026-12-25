<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_directory_lists_the_four_main_categories_in_order(): void
    {
        $response = $this->get(route('kategori.index'))->assertOk()->assertViewIs('kategori.index')
            ->assertSeeInOrder(['Eksplor Kategori', 'Wisata', 'Kuliner', 'Oleh-Oleh', 'Kerajinan', 'Rekomendasi Pilihan'])
            ->assertSee('<title>Kategori dan Rekomendasi | ', false)
            ->assertSee('class="es-catalog-search__desktop-icon"', false)
            ->assertSeeText('Belum tersedia')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('class="es-home-bino" href="'.route('bino-ai.index').'"', false)
            ->assertDontSeeText('Paling Populer')
            ->assertDontSeeText('Jasa Lokal')
            ->assertDontSeeText('Penginapan');

        $this->assertSame(['wisata', 'kuliner', 'oleh-oleh', 'kerajinan'], array_column($response->viewData('catalogCategories'), 'key'));
        $this->assertTrue($response->viewData('cards')->isEmpty());
    }

    public function test_unavailable_categories_do_not_link_to_aliases_or_other_catalogs(): void
    {
        Category::factory()->umkm()->create(['name' => 'Kuliner', 'slug' => 'kuliner-lokal']);
        Category::factory()->destination()->create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        Category::factory()->umkm()->create(['slug' => 'kerajinan', 'is_active' => false]);
        Category::factory()->umkm()->create(['name' => 'Kuliner', 'slug' => 'oleh-oleh']);

        $response = $this->get(route('kategori.index'))->assertOk();
        $links = array_column($response->viewData('catalogCategories'), 'href', 'key');

        $this->assertNull($links['kuliner']);
        $this->assertNull($links['kerajinan']);
        $this->assertSame(route('umkm.index', ['category' => 'oleh-oleh']), $links['oleh-oleh']);
        $response->assertDontSee('href="'.route('umkm.index', ['category' => 'kuliner-lokal']).'"', false);
    }

    public function test_search_matches_public_names_literally_and_keeps_main_categories(): void
    {
        $wisata = Category::factory()->destination()->create(['slug' => 'wisata']);
        $kuliner = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        Destination::factory()->for($wisata)->create(['name' => 'Wisata 100% Alam', 'status' => 'published', 'published_at' => now()]);
        Destination::factory()->for($wisata)->create(['name' => 'Wisata 100 Alam', 'status' => 'published', 'published_at' => now()]);
        Umkm::factory()->for($kuliner)->create(['name' => 'Kuliner 100% Sumedang', 'status' => 'published', 'published_at' => now()]);
        Umkm::factory()->for($kuliner)->create(['name' => 'Kuliner Draf 100%']);
        Umkm::factory()->for($kuliner)->create(['name' => 'Usaha 100% Terjadwal', 'status' => 'published', 'published_at' => now()->addDay()]);

        $result = $this->get(route('kategori.index', ['q' => ' 100% ']))->assertOk();
        $this->assertSame('100%', $result->viewData('query'));
        $this->assertSame(['Wisata 100% Alam', 'Kuliner 100% Sumedang'], $result->viewData('cards')->pluck('title')->all());
        $this->assertCount(4, $result->viewData('catalogCategories'));
        $this->get(route('kategori.index', ['q' => 'Rahasia']))->assertOk()->assertSeeText('Data tidak ditemukan');
    }

    public function test_directory_search_matches_published_product_names(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create([
            'name' => 'Warung Pojok', 'status' => 'published', 'published_at' => now(),
        ]);
        UmkmProduct::factory()->for($business)->create([
            'name' => 'Tahu Sumedang Spesial', 'status' => 'published', 'is_available' => true,
        ]);
        UmkmProduct::factory()->for($business)->create([
            'name' => 'Tahu Sumedang Rahasia', 'status' => 'draft', 'is_available' => true,
        ]);

        $response = $this->get(route('kategori.index', ['q' => 'Tahu Sumedang']))->assertOk()
            ->assertSeeText('Warung Pojok')
            ->assertSee('placeholder="Cari wisata, kuliner, oleh-oleh, atau kerajinan..."', false)
            ->assertDontSeeText('Tahu Sumedang Rahasia');

        $this->assertSame([$business->id], $response->viewData('cards')->pluck('objectId')->all());
    }

    public function test_category_counts_use_only_published_records_in_each_catalog(): void
    {
        $this->freezeTime();

        $kuliner = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $lodging = Category::factory()->destination()->create(['slug' => 'penginapan']);
        $published = ['status' => 'published', 'published_at' => now()->subMinute()];

        Destination::factory()->count(2)->create($published);
        Destination::factory()->for($lodging)->create($published);
        Umkm::factory()->for($kuliner)->create($published);
        Umkm::factory()->for($kuliner)->create($published)->delete();
        Umkm::factory()->for($kuliner)->create();
        Umkm::factory()->for($kuliner)->create(['status' => 'archived', 'published_at' => now()->subDay()]);
        Umkm::factory()->for($kuliner)->create(['status' => 'published', 'published_at' => now()->addDay()]);

        $response = $this->get(route('kategori.index'))->assertOk();

        $this->assertSame(['wisata' => 2, 'kuliner' => 1, 'oleh-oleh' => 0, 'kerajinan' => null],
            array_column($response->viewData('catalogCategories'), 'publishedCount', 'key'));
        $response->assertSeeText('2 destinasi')->assertSeeText('1 usaha')->assertSeeText('0 usaha');
    }

    public function test_lodging_is_excluded_from_v2_results_while_direct_legacy_routes_still_work(): void
    {
        $lodging = Category::factory()->destination()->create(['name' => 'Penginapan', 'slug' => 'penginapan']);
        $legacy = Category::factory()->destination()->create(['name' => 'Penginapan', 'slug' => 'penginapan-legacy']);
        $stay = Destination::factory()->for($lodging)->create(['name' => 'Pondok Panorama', 'status' => 'published', 'published_at' => now()]);
        $legacyStay = Destination::factory()->for($legacy)->create(['name' => 'Pondok Lama', 'status' => 'published', 'published_at' => now()]);

        foreach ([route('home'), route('kategori.index'), route('kategori.index', ['q' => 'Pondok']), route('wisata.index', ['q' => 'Pondok'])] as $url) {
            $this->get($url)->assertOk()->assertDontSeeText($stay->name)->assertDontSeeText($legacyStay->name)
                ->assertDontSee('penginapan-legacy')->assertDontSeeText('Penginapan');
        }
        $this->get(route('wisata.index', ['category' => $lodging->slug]))->assertOk()->assertSeeText($stay->name);
        $this->get(route('wisata.index', ['category' => $legacy->slug]))->assertOk()->assertSeeText($legacyStay->name);
        $this->get(route('wisata.show', $stay->slug))->assertOk();
    }

    public function test_production_v2_catalogs_exclude_demo_slugs_and_preview_fixtures(): void
    {
        $food = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $demoCategory = Category::factory()->destination()->create(['slug' => 'demo-alam', 'name' => 'Alam Data Contoh']);
        $otherCategory = Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);
        $demoBusiness = Umkm::factory()->for($food)->create([
            'name' => 'Kedai Palsu Lokal', 'slug' => 'demo-umkm-kedai', 'status' => 'published', 'published_at' => now(),
        ]);
        $demoLegacyBusiness = Umkm::factory()->for($otherCategory)->create([
            'name' => 'Jasa Palsu Lokal', 'slug' => 'demo-umkm-jasa', 'status' => 'published', 'published_at' => now(),
        ]);
        $demoDestination = Destination::factory()->for($demoCategory)->create([
            'name' => 'Bukit Palsu Lokal', 'slug' => 'demo-bukit', 'status' => 'published', 'published_at' => now(),
        ]);

        $this->get(route('home'))->assertOk()->assertSeeText($demoBusiness->name)->assertSeeText('Data demo');

        $this->app->instance('env', 'production');

        foreach ([
            route('home'), route('kategori.index'),
            route('wisata.index', ['preview' => 'figma']),
            route('umkm.index', ['category' => 'kuliner', 'preview' => 'figma']),
            route('umkm.index', ['category' => 'jasa-lokal', 'preview' => 'figma']),
        ] as $url) {
            $this->get($url)->assertOk()->assertDontSeeText($demoBusiness->name)->assertDontSeeText($demoDestination->name)
                ->assertDontSeeText($demoLegacyBusiness->name)->assertDontSeeText($demoCategory->name)
                ->assertDontSee('data:image/webp;base64,', false);
        }

        $this->get(route('wisata.show', $demoDestination->slug))->assertNotFound();
        $this->get(route('umkm.show', $demoBusiness->slug))->assertNotFound();
    }

    public function test_directory_rejects_malformed_search_input(): void
    {
        foreach ([['Array'], str_repeat('a', 101)] as $query) {
            $this->get(route('kategori.index', ['q' => $query]))
                ->assertRedirect(route('kategori.index'))
                ->assertSessionHasErrors('q');
        }
    }
}

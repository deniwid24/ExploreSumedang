<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_directory_lists_the_six_figma_categories_and_keeps_navigation_connected(): void
    {
        $response = $this->get(route('kategori.index'))
            ->assertOk()
            ->assertViewIs('kategori.index')
            ->assertSeeInOrder([
                'Kategori Potensi Lokal', 'Semua (6)', 'Paling Populer', 'Khas Sunda',
                'Kuliner', 'Wisata', 'Kerajinan', 'Oleh-Oleh', 'Penginapan', 'Jasa Lokal',
                'Bingung Memilih?', 'PEMBERDAYAAN UMKM SUMEDANG',
            ])
            ->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('35+ Tempat')
            ->assertDontSee('Semua pelaku usaha dan destinasi telah terkurasi');

        $this->assertSame([null, null, null, null, null, null], $response->viewData('cards')->pluck('publishedCount')->all());
        $this->get(route('home'))->assertOk()->assertSee('href="'.route('kategori.index').'"', false);
    }

    public function test_directory_links_active_category_matches_and_counts_only_public_records(): void
    {
        $this->freezeTime();

        $kuliner = Category::factory()->umkm()->create(['name' => 'Kuliner', 'slug' => 'kuliner-lokal']);
        Category::factory()->destination()->create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        Category::factory()->umkm()->create(['name' => 'Kerajinan', 'slug' => 'kerajinan', 'is_active' => false]);
        Umkm::factory()->for($kuliner)->create(['status' => 'published', 'published_at' => now()->subMinute()]);
        Umkm::factory()->for($kuliner)->create();
        Umkm::factory()->for($kuliner)->create(['status' => 'published', 'published_at' => now()->addDay()]);

        $response = $this->get(route('kategori.index'))->assertOk()
            ->assertSee(route('umkm.index', ['category' => $kuliner->slug]));
        $cards = $response->viewData('cards')->keyBy('key');

        $this->assertSame(1, $cards['kuliner']['publishedCount']);
        $this->assertSame(route('umkm.index', ['category' => $kuliner->slug]), $cards['kuliner']['url']);
        $this->assertSame(route('umkm.index', ['category' => 'kerajinan']), $cards['kerajinan']['url']);
        $this->assertNull($cards['kerajinan']['publishedCount']);
        $this->assertSame(route('wisata.index'), $cards['penginapan']['url']);
    }

    public function test_directory_search_matches_editorial_text_or_public_names_literally(): void
    {
        $this->freezeTime();

        $wisata = Category::factory()->destination()->create(['slug' => 'wisata']);
        $penginapan = Category::factory()->destination()->create(['slug' => 'penginapan']);
        Destination::factory()->for($wisata)->create([
            'name' => 'Wisata 100% Alam',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Destination::factory()->for($penginapan)->create([
            'name' => 'Penginapan 100 Alam',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Destination::factory()->for($penginapan)->create(['name' => 'Penginapan Rahasia 100%']);

        $result = $this->get(route('kategori.index', ['q' => ' 100% ']))->assertOk();
        $this->assertSame('100%', $result->viewData('query'));
        $this->assertSame(['wisata'], $result->viewData('cards')->pluck('key')->all());

        $editorial = $this->get(route('kategori.index', ['q' => 'Anyaman']))->assertOk();
        $this->assertSame(['kerajinan'], $editorial->viewData('cards')->pluck('key')->all());

        $private = $this->get(route('kategori.index', ['q' => 'Rahasia']))->assertOk();
        $this->assertTrue($private->viewData('cards')->isEmpty());
    }

    public function test_directory_reserves_canonical_slugs_when_a_category_name_conflicts(): void
    {
        Category::factory()->umkm()->create(['name' => 'Kuliner', 'slug' => 'oleh-oleh']);

        $response = $this->get(route('kategori.index'))->assertOk();
        $cards = $response->viewData('cards')->keyBy('key');

        $this->assertSame(route('umkm.index'), $cards['kuliner']['url']);
        $this->assertNull($cards['kuliner']['publishedCount']);
        $this->assertSame(route('umkm.index', ['category' => 'oleh-oleh']), $cards['oleh-oleh']['url']);
        $this->assertSame(0, $cards['oleh-oleh']['publishedCount']);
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

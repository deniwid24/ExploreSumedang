<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationImage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class LodgingCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_figma_preview_requires_an_active_lodging_category_and_is_private(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->destination()->create(['slug' => 'penginapan']);

        $this->get(route('wisata.index', ['category' => $category->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('wisata.penginapan')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeInOrder(['Glamping Riverside Citengah', 'Toga Hill Resort & Villa', 'Sapphire City Hotel Sumedang', 'Villa Nuansa Alam Tampomas', 'Eiger Coffee Glamp Camp', 'Homestay Asri Situraja'])
            ->assertSee('Rp 450.000')
            ->assertSee('data:image/webp;base64,', false)
            ->assertSee('Sewa unit belum tersedia')
            ->assertDontSee('href="'.route('wisata.index').'/', false);

        $this->assertDatabaseCount('destinations', 0);
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_live_catalog_uses_the_public_record_without_exposing_mockup_or_ticket_price(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->destination()->create(['slug' => 'penginapan']);
        $destination = $this->published($category, ['name' => 'Pondok Publik', 'district' => 'Situraja', 'summary' => 'Deskripsi pengelola.', 'ticket_price' => 99000]);
        DestinationImage::factory()->for($destination)->create(['path' => 'destinations/pondok.jpg']);
        Destination::factory()->for($category)->create(['name' => 'Pondok Pribadi']);

        $this->get(route('wisata.index', ['category' => $category->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('catalog.index')->assertSee('es-v2--public')
            ->assertSeeTextInOrder(['Pondok Publik', 'Situraja', 'Deskripsi pengelola.', 'Tarif belum tersedia'])
            ->assertSee('destinations/pondok.jpg')
            ->assertSee(route('wisata.show', $destination->slug))
            ->assertDontSeeText('Pondok Pribadi')
            ->assertDontSeeText('Rp 99.000')
            ->assertDontSeeText('Glamping Riverside Citengah')
            ->assertDontSeeText('15+ Properti Terverifikasi')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    #[TestWith([null], 'missing')]
    #[TestWith([false], 'inactive')]
    #[TestWith([true], 'wrong type')]
    public function test_invalid_lodging_category_keeps_existing_validation(?bool $wrongType): void
    {
        if ($wrongType === true) {
            Category::factory()->umkm()->create(['slug' => 'penginapan']);
        } elseif ($wrongType === false) {
            Category::factory()->destination()->create(['slug' => 'penginapan', 'is_active' => false]);
        }

        $this->getJson(route('wisata.index', ['category' => 'penginapan', 'preview' => 'figma']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->get(route('kategori.index'))->assertOk()->assertDontSeeText('Penginapan');
    }

    public function test_lodging_view_uses_the_v2_catalog_for_the_exact_slug_and_existing_aliases(): void
    {
        Category::factory()->destination()->create(['slug' => 'penginapan']);
        $other = Category::factory()->destination()->create(['name' => 'Penginapan', 'slug' => 'penginapan-lain']);

        $url = route('wisata.index', ['category' => 'penginapan']);
        $this->get(route('kategori.index'))->assertOk()->assertDontSee($url);
        $this->get($url)->assertOk()->assertViewIs('catalog.index')
            ->assertSee('name="category" value="penginapan"', false);

        $this->get(route('wisata.index'))->assertOk()->assertViewIs('catalog.index');
        $aliasListing = $this->published($other, ['name' => 'Penginapan Alias Uji', 'summary' => null, 'description' => 'Deskripsi alias publik.']);
        $this->get(route('wisata.index', ['category' => $other->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')->assertViewHas('isPreview', false)
            ->assertSeeText($aliasListing->name)
            ->assertSeeText('Deskripsi alias publik.')
            ->assertSee('value="'.$other->slug.'" selected', false);
    }

    public function test_search_and_pagination_remain_within_lodging_and_use_live_data(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'penginapan']);
        $other = Category::factory()->destination()->create(['slug' => 'alam-fixture']);
        $this->published($other, ['name' => 'Villa Luar Kategori']);
        $this->published($category, ['name' => 'Penginapan Tanpa Kata Kunci']);
        foreach (range(1, 10) as $number) {
            $this->published($category, ['name' => 'Villa '.$number]);
        }

        $filters = ['category' => $category->slug, 'q' => 'Villa'];
        $response = $this->get(route('wisata.index', $filters + ['preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')->assertViewHas('isPreview', false)
            ->assertDontSee('Villa Luar Kategori')
            ->assertSee('name="category" value="penginapan"', false)
            ->assertSee('rel="next"', false);
        $destinations = $response->viewData('destinations');
        $this->assertSame(10, $destinations->total());
        $this->assertCount(9, $destinations->items());

        $this->get($destinations->nextPageUrl())
            ->assertOk()->assertViewIs('catalog.index')->assertSee('Villa 1')->assertDontSee('Villa 10');
        $this->get(route('wisata.index', $filters + ['page' => 3]))->assertNotFound();
    }

    public function test_empty_states_distinguish_empty_catalog_and_no_search_match(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'penginapan']);
        $url = route('wisata.index', ['category' => $category->slug]);
        $this->get($url)->assertOk()->assertSeeText('Belum ada penginapan yang dipublikasikan');
        $this->get($url.'&q=tidak-ada')->assertOk()->assertSeeText('Penginapan tidak ditemukan')
            ->assertSee('href="'.$url.'">Reset pencarian', false);
    }

    /** @param array<string, mixed> $attributes */
    private function published(Category $category, array $attributes): Destination
    {
        return Destination::factory()->for($category)->create($attributes + [
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PublicTourismTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-17 12:00:00'));
    }

    public function test_home_displays_the_three_latest_public_destinations_with_related_content(): void
    {
        $oldest = $this->published(['name' => 'Wisata Terlama', 'published_at' => now()->subDays(4)]);
        $middle = $this->published(['name' => 'Wisata Ketiga', 'published_at' => now()->subDays(3)]);
        $second = $this->published(['name' => 'Wisata Kedua', 'published_at' => now()->subDays(2)]);
        $newest = $this->published(['name' => 'Wisata Terbaru', 'published_at' => now()->subDay()]);
        Destination::factory()->create(['name' => 'Draft Rahasia']);

        $previousLazyLoadingSetting = Model::preventsLazyLoading();
        Model::preventLazyLoading();
        try {
            $response = $this->get(route('home'))->assertOk()->assertViewIs('home');
        } finally {
            Model::preventLazyLoading($previousLazyLoadingSetting);
        }

        $this->assertSame([$newest->id, $second->id, $middle->id], $response->viewData('cards')->pluck('objectId')->all());
        $response->assertSee('Wisata Terbaru')->assertDontSee($oldest->name)->assertDontSee('Draft Rahasia');
        $this->assertSame(route('wisata.show', $newest->slug), $response->viewData('cards')->first()['detailUrl']);
    }

    public function test_catalog_has_an_empty_state_before_any_destination_is_published(): void
    {
        Destination::factory()->create();

        $response = $this->get(route('wisata.index'))->assertOk()->assertViewIs('catalog.index');

        $this->assertSame(0, $response->viewData('destinations')->total());
        $response->assertSee('Belum ada wisata yang dipublikasikan')
            ->assertSeeText('Filter')
            ->assertSee('name="category"', false)
            ->assertSeeText('Terapkan Filter');
    }

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_figma_catalog_preview_is_explicit_private_and_has_no_fabricated_detail_links(string $environment): void
    {
        $this->app->instance('env', $environment);

        $this->get(route('wisata.index'))->assertOk()->assertDontSee('Nabawadatala Citengah');
        $this->get(route('wisata.index', ['preview' => 'figma']))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeInOrder(['Nabawadatala Citengah', 'Kampung Toga', 'Curug Cinulang', 'Tahura Gunung Palasari', 'Danau Jatigede & Al-Kamil', 'Wisata Air Gajah Depa'])
            ->assertSee('Detail contoh belum tersedia')
            ->assertDontSee('href="'.route('wisata.index').'/', false);

        $this->get(route('wisata.index', ['preview' => 'figma', 'q' => 'Nabawadatala']))
            ->assertOk()->assertSee('Data tidak ditemukan')->assertDontSee('Nabawadatala Citengah');
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_catalog_uses_published_photos_prices_and_detail_links_even_with_preview_parameter(string $environment): void
    {
        $category = Category::factory()->destination()->create(['name' => 'Wisata Alam', 'slug' => 'alam-publik']);
        $destination = $this->published(['name' => 'Puncak Katalog', 'ticket_price' => 7500, 'category_id' => $category->id]);
        DestinationImage::factory()->for($destination)->create(['path' => 'destinations/puncak-katalog.jpg']);
        $this->app->instance('env', $environment);

        $this->get(route('wisata.index', ['preview' => 'figma']))->assertOk()
            ->assertSee('Puncak Katalog')
            ->assertSee('Rp 7.500')
            ->assertSee('destinations/puncak-katalog.jpg')
            ->assertSee(route('wisata.show', $destination->slug))
            ->assertSee('value="'.$category->slug.'"', false)
            ->assertDontSee('28+ Destinasi Terverifikasi')
            ->assertDontSee('310+ ulasan')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    public function test_search_matches_destination_name_and_combines_with_category_filter(): void
    {
        $nature = Category::factory()->destination()->create(['slug' => 'alam']);
        $culture = Category::factory()->destination()->create(['slug' => 'budaya']);
        $matching = $this->published(['name' => 'Bukit Hijau', 'category_id' => $nature->id]);
        $this->published(['name' => 'Bukit Cerita', 'category_id' => $culture->id]);
        $this->published(['name' => 'Danau Teduh', 'category_id' => $nature->id]);

        $response = $this->get(route('wisata.index', ['q' => '  Bukit  ', 'category' => 'alam']))->assertOk();

        $this->assertSame([$matching->id], $response->viewData('destinations')->getCollection()->modelKeys());
        $this->assertSame('Bukit', $response->viewData('filters')['q']);
        $response->assertSee('Bukit Hijau')->assertDontSee('Bukit Cerita')->assertDontSee('Danau Teduh');
        $response->assertSee('value="budaya"', false)->assertSee('value="alam" selected', false)
            ->assertSee('placeholder="Cari tempat atau produk wisata..."', false)
            ->assertSee('aria-label="Ubah filter jenis wisata yang aktif"', false)
            ->assertSeeText('Filter')->assertSeeText('Terapkan Filter')
            ->assertSee('class="es-catalog-search__desktop-icon"', false);
    }

    public function test_destination_filters_combine_category_district_and_available_ticket_prices(): void
    {
        $nature = Category::factory()->destination()->create(['slug' => 'alam', 'name' => 'Wisata Alam']);
        $free = $this->published([
            'name' => 'Curug Gratis', 'category_id' => $nature->id, 'district' => 'Cimalaka', 'ticket_price' => 0,
        ]);
        $this->published([
            'name' => 'Curug Berbayar', 'category_id' => $nature->id, 'district' => 'Cimalaka', 'ticket_price' => 15000,
        ]);
        $this->published([
            'name' => 'Curug Kecamatan Lain', 'category_id' => $nature->id, 'district' => 'Tanjungsari', 'ticket_price' => 0,
        ]);
        $this->published([
            'name' => 'Curug Tarif Belum Diisi', 'category_id' => $nature->id, 'district' => 'Cimalaka', 'ticket_price' => null,
        ]);

        $response = $this->get(route('wisata.index', [
            'category' => 'alam', 'district' => 'Cimalaka', 'ticket' => 'free',
        ]))->assertOk()->assertSeeText('Curug Gratis')->assertDontSeeText('Curug Berbayar')
            ->assertDontSeeText('Curug Kecamatan Lain')->assertDontSeeText('Curug Tarif Belum Diisi')
            ->assertSee('value="Cimalaka" selected', false)
            ->assertSee('value="free" selected', false)
            ->assertSee('value="paid"', false)
            ->assertSeeText('Filter')->assertSeeText('Reset Filter')->assertSeeText('Terapkan Filter');

        $this->assertSame([$free->id], $response->viewData('destinations')->getCollection()->modelKeys());
        $this->assertSame(['Cimalaka', 'Tanjungsari'], $response->viewData('filterOptions')['districts']);
        $this->assertSame([
            ['value' => 'free', 'label' => 'Gratis'],
            ['value' => 'paid', 'label' => 'Berbayar'],
        ], $response->viewData('filterOptions')['tickets']);
    }

    public function test_search_does_not_interpret_sql_input_as_a_query(): void
    {
        $this->published(['name' => 'Destinasi Biasa']);

        $response = $this->get(route('wisata.index', ['q' => "' OR 1=1 --"]))->assertOk();

        $this->assertSame(0, $response->viewData('destinations')->total());
        $response->assertSee('Data tidak ditemukan');
    }

    public function test_search_treats_wildcards_as_literal_characters(): void
    {
        $matching = $this->published(['name' => 'Alam 100% Asri']);
        $this->published(['name' => 'Alam 100 Asri']);

        $response = $this->get(route('wisata.index', ['q' => '100%']))->assertOk();

        $this->assertSame([$matching->id], $response->viewData('destinations')->getCollection()->pluck('id')->all());
    }

    public function test_catalog_pagination_retains_valid_search_and_category_filters(): void
    {
        $category = Category::factory()->destination()->create(['slug' => 'alam']);
        for ($index = 1; $index <= 10; $index++) {
            $this->published([
                'name' => 'Bukit '.$index,
                'category_id' => $category->id,
                'district' => 'Cimalaka',
                'ticket_price' => 0,
            ]);
        }

        $response = $this->get(route('wisata.index', [
            'q' => 'Bukit', 'category' => 'alam', 'district' => 'Cimalaka', 'ticket' => 'free',
        ]))->assertOk();
        $destinations = $response->viewData('destinations');

        $this->assertSame(10, $destinations->total());
        $this->assertCount(9, $destinations->items());
        $this->assertStringContainsString('q=Bukit', $destinations->nextPageUrl());
        $this->assertStringContainsString('category=alam', $destinations->nextPageUrl());
        $this->assertStringContainsString('district=Cimalaka', $destinations->nextPageUrl());
        $this->assertStringContainsString('ticket=free', $destinations->nextPageUrl());
        $next = $this->get($destinations->nextPageUrl())->assertOk()->viewData('destinations');
        $this->assertSame(2, $next->currentPage());
        $this->assertCount(1, $next->items());
    }

    public function test_catalog_rejects_pages_beyond_the_available_results(): void
    {
        $this->get(route('wisata.index', ['page' => 2]))->assertNotFound();
        $this->published();
        $this->get(route('wisata.index', ['page' => 2]))->assertNotFound();
        $this->get(route('wisata.index', ['page' => 1]))->assertOk();
    }

    #[DataProvider('invalidSearchParameters')]
    public function test_catalog_rejects_invalid_parameter_shapes_and_values(array $parameters, string $field): void
    {
        $this->getJson(route('wisata.index', $parameters))->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidSearchParameters(): array
    {
        return [
            'search array' => [['q' => ['unexpected']], 'q'],
            'search too long' => [['q' => str_repeat('a', 101)], 'q'],
            'category array' => [['category' => ['unexpected']], 'category'],
            'unknown category' => [['category' => 'not-a-category'], 'category'],
            'malformed category' => [['category' => '../unsafe'], 'category'],
            'page zero' => [['page' => 0], 'page'],
            'page array' => [['page' => [1]], 'page'],
            'page too large' => [['page' => 10001], 'page'],
        ];
    }

    public function test_catalog_does_not_accept_inactive_or_umkm_categories(): void
    {
        $inactive = Category::factory()->destination()->create(['is_active' => false]);
        $business = Category::factory()->umkm()->create();

        $this->getJson(route('wisata.index', ['category' => $inactive->slug]))->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->getJson(route('wisata.index', ['category' => $business->slug]))->assertUnprocessable()->assertJsonValidationErrors('category');

        $response = $this->get(route('wisata.index'))->assertOk();
        $this->assertFalse($response->viewData('categories')->contains('id', $inactive->id));
        $this->assertFalse($response->viewData('categories')->contains('id', $business->id));
    }

    public function test_invalid_browser_filters_redirect_to_the_clean_catalog_with_validation_errors(): void
    {
        $this->from(route('wisata.index', ['page' => 0]))
            ->get(route('wisata.index', ['page' => 0]))
            ->assertRedirect(route('wisata.index'))
            ->assertSessionHasErrors('page');
    }

    public function test_detail_displays_gallery_category_location_price_hours_and_map(): void
    {
        $category = Category::factory()->destination()->create(['name' => 'Panorama Alam']);
        $destination = $this->published([
            'category_id' => $category->id,
            'name' => 'Bukit Contoh',
            'description' => "Deskripsi destinasi contoh.\nParagraf kedua.",
            'address' => 'Alamat demonstrasi Sumedang',
            'ticket_price' => '15000.50',
            'opening_hours' => ['monday' => ['08:00', '17:00']],
            'latitude' => '-6.8580000',
            'longitude' => '107.9210000',
        ]);
        DestinationImage::factory()->for($destination)->create(['path' => 'destinations/example.jpg', 'alt_text' => 'Galeri destinasi contoh', 'caption' => 'Foto contoh']);
        DestinationImage::factory()->for($destination)->create(['path' => 'destinations/gallery.jpg', 'sort_order' => 1, 'alt_text' => null]);

        $response = $this->get(route('wisata.show', $destination->slug))->assertOk()->assertViewIs('wisata.show');

        $response->assertSee('Bukit Contoh')->assertSee('Deskripsi destinasi contoh.')->assertSee('Panorama Alam')
            ->assertSee('Alamat demonstrasi Sumedang')->assertSee('15.000')->assertSee('08:00')->assertSee('17:00')
            ->assertSee('Galeri destinasi contoh')->assertSee('Foto contoh')->assertSee('destinations/example.jpg', false)
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=-6.8580000%2C107.9210000"', false)
            ->assertSee('aria-label="Kembali ke katalog wisata"', false)
            ->assertSee('aria-label="Foto berikutnya"', false)
            ->assertSee('data-es-gallery-marker', false)
            ->assertSeeText('Foto 1 dari 2')
            ->assertSee('alt="Foto Bukit Contoh 2"', false)
            ->assertSeeText('Belum ada rating')
            ->assertDontSeeText('Buka Sekarang');
        $this->assertTrue($response->viewData('destination')->relationLoaded('category'));
        $this->assertTrue($response->viewData('destination')->relationLoaded('images'));
    }

    public function test_detail_labels_unknown_operational_information_and_hides_map_without_coordinates(): void
    {
        $destination = $this->published(['ticket_price' => null, 'opening_hours' => null, 'latitude' => null, 'longitude' => null]);

        $this->get(route('wisata.show', $destination->slug))->assertOk()
            ->assertSee('Belum tersedia')
            ->assertSeeText('Foto belum tersedia')
            ->assertSeeText('Informasi fasilitas belum tersedia.')
            ->assertSeeText('Kontak publik belum tersedia.')
            ->assertDontSee('Lihat di Google Maps');
    }

    public function test_detail_omits_invalid_coordinates_and_creator_contact(): void
    {
        $creator = User::factory()->create(['email' => 'creator-private@example.test']);
        $destination = $this->published(['created_by' => $creator->id, 'latitude' => 91, 'longitude' => 107]);

        $this->get(route('wisata.show', $destination->slug))->assertOk()
            ->assertSeeText('Koordinat belum tersedia.')
            ->assertSeeText('Kontak publik belum tersedia.')
            ->assertDontSee($creator->email)
            ->assertDontSee('https://www.google.com/maps/search/');
    }

    public function test_a_zero_ticket_price_is_presented_as_free(): void
    {
        $destination = $this->published(['ticket_price' => '0.00']);

        $this->get(route('wisata.show', $destination->slug))->assertOk()->assertSee('Gratis');
    }

    public function test_public_html_escapes_destination_and_gallery_text(): void
    {
        $destination = $this->published([
            'name' => '<script>alert(1)</script>',
            'description' => '<img src=x onerror=alert(2)>',
            'address' => '<b>Alamat</b>',
        ]);
        DestinationImage::factory()->for($destination)->create(['caption' => '<script>alert(3)</script>', 'path' => 'destinations/safe.jpg']);

        $this->get(route('home'))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('wisata.show', $destination->slug))->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;img src=x onerror=alert(2)&gt;', false)->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertSee('&lt;b&gt;Alamat&lt;/b&gt;', false)
            ->assertSee('&lt;script&gt;alert(3)&lt;/script&gt;', false)->assertDontSee('<script>alert(3)</script>', false);
    }

    #[DataProvider('hiddenDestinationStates')]
    public function test_non_public_destinations_are_hidden_from_home_catalog_and_direct_detail(string $state): void
    {
        $destination = $this->published(['name' => 'Destinasi Tersembunyi']);

        match ($state) {
            'draft' => $destination->forceFill(['status' => 'draft'])->save(),
            'archived' => $destination->forceFill(['status' => 'archived'])->save(),
            'future' => $destination->forceFill(['published_at' => now()->addDay()])->save(),
            'missing publication date' => $destination->forceFill(['published_at' => null])->save(),
            'inactive category' => $destination->category->update(['is_active' => false]),
            'umkm category' => $destination->category->update(['type' => 'umkm']),
            'soft deleted' => $destination->delete(),
        };

        $home = $this->get(route('home'))->assertOk();
        $catalog = $this->get(route('wisata.index'))->assertOk();

        $this->assertFalse($home->viewData('cards')->contains('objectId', $destination->id));
        $this->assertSame(0, $catalog->viewData('destinations')->total());
        $this->get(route('wisata.show', $destination->slug))->assertNotFound();
    }

    public static function hiddenDestinationStates(): array
    {
        return array_combine(
            ['draft', 'archived', 'future', 'missing publication date', 'inactive category', 'umkm category', 'soft deleted'],
            array_map(fn (string $state): array => [$state], ['draft', 'archived', 'future', 'missing publication date', 'inactive category', 'umkm category', 'soft deleted']),
        );
    }

    #[DataProvider('invalidSlugs')]
    public function test_unknown_or_invalid_slugs_return_not_found(string $slug): void
    {
        $this->get('/wisata/'.$slug)->assertNotFound();
    }

    public static function invalidSlugs(): array
    {
        return [
            'missing' => ['not-found'],
            'uppercase' => ['Invalid-Slug'],
            'underscore' => ['invalid_slug'],
            'script characters' => ['%3Cscript%3E'],
            'oversized' => [str_repeat('a', 181)],
        ];
    }

    public function test_gallery_never_exposes_private_disks_or_unsafe_paths(): void
    {
        $destination = $this->published();
        DestinationImage::factory()->for($destination)->create(['disk' => 'local', 'path' => 'private-record.jpg', 'sort_order' => 0]);
        DestinationImage::factory()->for($destination)->create(['disk' => 'public', 'path' => '../private-record.jpg', 'sort_order' => 1]);

        $this->get(route('wisata.show', $destination->slug))->assertOk()->assertSeeText('Foto belum tersedia')
            ->assertDontSee('private-record.jpg')->assertDontSee('data-es-gallery-next', false);
    }

    /** @param array<string, mixed> $attributes */
    private function published(array $attributes = []): Destination
    {
        return Destination::factory()->create(array_replace([
            'status' => 'published',
            'published_at' => now()->subHour(),
        ], $attributes));
    }
}

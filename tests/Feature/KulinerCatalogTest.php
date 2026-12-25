<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\UmkmProduct;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class KulinerCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_figma_preview_is_private_and_uses_six_inactive_fixtures(string $environment): void
    {
        $this->app->instance('env', $environment);
        Category::factory()->umkm()->create(['slug' => 'kuliner']);

        $this->get(route('umkm.index', ['category' => 'kuliner', 'preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.kuliner')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeTextInOrder([
                'PNSEAFOOD Tanjungsari',
                'Tahu Bungkerng Asli 1917',
                'Rumah Makan Saung Teko',
                'Sate Iting Sumedang',
                'Saung Tahu Renyah Citengah',
                'Kedai Kopi Geulis Priangan',
            ])
            ->assertSeeText('Contoh Sentra Kuliner')
            ->assertSeeText('Rp 25.000 - 85.000')
            ->assertSee('data:image/webp;base64,', false)
            ->assertSee('disabled aria-label="Hubungi WA belum tersedia"', false)
            ->assertSee('disabled aria-label="Detail Menu belum tersedia"', false)
            ->assertSee('disabled aria-label="Simpan ke favorit belum tersedia"', false)
            ->assertSee('disabled aria-label="Urutkan: Terpopuler — pengurutan belum tersedia"', false)
            ->assertSee('disabled aria-label="Daftar Kuliner belum tersedia"', false)
            ->assertDontSee('href="https://wa.me/', false);

        $this->assertDatabaseCount('umkms', 0);
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_catalog_uses_published_business_data_and_ignores_preview(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = $this->publish($category, [
            'name' => 'Warung Publik',
            'slug' => 'warung-publik',
            'summary' => 'Hidangan warung dari katalog.',
            'address' => 'Jalan Pasar',
            'district' => 'Cimalaka',
            'contact_phone' => '0812-3456-7890',
        ]);
        UmkmImage::factory()->for($business)->create(['path' => 'umkm/warung-publik.webp']);
        $draft = Umkm::factory()->for($category)->create(['name' => 'Warung Privat']);

        $this->get(route('umkm.index', ['category' => 'kuliner', 'preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')
            ->assertSeeText('Warung Publik')
            ->assertSeeText('Jalan Pasar, Cimalaka')
            ->assertSeeText('Hidangan warung dari katalog.')
            ->assertSee('umkm/warung-publik.webp')
            ->assertSeeText('Menampilkan 1–1 dari 1 usaha kuliner')
            ->assertSee('placeholder="Cari makanan atau tempat kuliner..."', false)
            ->assertSee('href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="'.route('umkm.show', 'warung-publik').'"', false)
            ->assertDontSeeText('Warung Privat')
            ->assertDontSeeText('Sentra Resmi')
            ->assertDontSeeText('35+ Sentra Kuliner Terverifikasi')
            ->assertDontSeeText('Terpopuler')
            ->assertDontSeeText('Rp 25.000 - 85.000')
            ->assertDontSeeText('50 ulasan')
            ->assertDontSee('data:image/webp;base64,', false);

        $this->get(route('umkm.show', $business->slug))->assertOk()->assertViewIs('umkm.show');
        $this->get(route('umkm.show', $draft->slug))->assertNotFound();
    }

    public function test_culinary_search_combines_public_product_kind_location_and_price_filters(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $match = $this->publish($category, ['name' => 'Warung Sudut', 'district' => 'Cimalaka']);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Tahu Sumedang Spesial', 'kind' => 'food', 'price_rupiah' => 25000,
            'status' => 'published', 'is_available' => true,
        ]);

        $drinkBusiness = $this->publish($category, ['name' => 'Kedai Minum', 'district' => 'Cimalaka']);
        UmkmProduct::factory()->for($drinkBusiness)->create([
            'name' => 'Es Teh', 'kind' => 'drink', 'price_rupiah' => 12000,
            'status' => 'published', 'is_available' => true,
        ]);

        $expensiveBusiness = $this->publish($category, ['name' => 'Warung Mahal', 'district' => 'Cimalaka']);
        UmkmProduct::factory()->for($expensiveBusiness)->create([
            'name' => 'Menu Mahal', 'kind' => 'food', 'price_rupiah' => 48000,
            'status' => 'published', 'is_available' => true,
        ]);

        $otherDistrict = $this->publish($category, ['name' => 'Warung Jauh', 'district' => 'Tanjungsari']);
        UmkmProduct::factory()->for($otherDistrict)->create([
            'name' => 'Tahu Kecamatan Lain', 'kind' => 'food', 'price_rupiah' => 25000,
            'status' => 'published', 'is_available' => true,
        ]);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Menu Draf Privat', 'kind' => 'other', 'price_rupiah' => 1000,
            'status' => 'draft', 'is_available' => true,
        ]);

        $response = $this->get(route('umkm.index', [
            'category' => 'kuliner',
            'q' => 'Tahu Sumedang',
            'district' => 'Cimalaka',
            'product_kind' => 'food',
            'price_band' => '10000-25000',
            'price_min' => 20000,
            'price_max' => 30000,
        ]))->assertOk()->assertSeeText('Warung Sudut')->assertDontSeeText('Kedai Minum')
            ->assertDontSeeText('Warung Mahal')->assertDontSeeText('Warung Jauh')
            ->assertSee('value="food" selected', false)
            ->assertSee('value="Cimalaka" selected', false)
            ->assertSee('value="10000-25000" selected', false)
            ->assertSee('name="price_band"', false)
            ->assertSee('placeholder="Cari makanan atau tempat kuliner..."', false)
            ->assertSeeText('Filter')->assertSeeText('Reset Filter')->assertSeeText('Terapkan Filter');

        $this->assertSame([$match->id], $response->viewData('businesses')->modelKeys());
        $options = $response->viewData('filterOptions');
        $this->assertSame(['Cimalaka', 'Tanjungsari'], $options['districts']);
        $this->assertEqualsCanonicalizing(['food', 'drink'], array_column($options['productKinds'], 'value'));
        $this->assertSame(['10000-25000', '25000-50000'], array_column($options['priceBands'], 'value'));
        $this->assertSame(['min' => 12000, 'max' => 48000], $options['priceRange']);
    }

    public function test_price_range_must_be_in_ascending_order(): void
    {
        Category::factory()->umkm()->create(['slug' => 'kuliner']);

        $this->getJson(route('umkm.index', [
            'category' => 'kuliner', 'price_min' => 30000, 'price_max' => 20000,
        ]))->assertUnprocessable()->assertJsonValidationErrors('price_max');
        $this->getJson(route('umkm.index', [
            'category' => 'kuliner', 'price_band' => 'unsupported',
        ]))->assertUnprocessable()->assertJsonValidationErrors('price_band');
    }

    public function test_price_bands_are_data_driven_and_filter_their_boundary_values(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $businessesByPrice = [];

        foreach ([9999, 10000, 25000, 25001, 50000, 50001] as $price) {
            $business = $this->publish($category, ['name' => 'Produk Rp '.$price, 'district' => 'Cimalaka']);
            UmkmProduct::factory()->for($business)->create([
                'name' => 'Menu Rp '.$price,
                'kind' => 'food',
                'price_rupiah' => $price,
                'status' => 'published',
                'is_available' => true,
            ]);
            $businessesByPrice[$price] = $business;
        }

        $response = $this->get(route('umkm.index', ['category' => 'kuliner']))->assertOk();
        $this->assertSame(
            ['under-10000', '10000-25000', '25000-50000', 'above-50000'],
            array_column($response->viewData('filterOptions')['priceBands'], 'value'),
        );

        $expectedIds = [
            'under-10000' => [$businessesByPrice[9999]->id],
            '10000-25000' => [$businessesByPrice[10000]->id, $businessesByPrice[25000]->id],
            '25000-50000' => [$businessesByPrice[25001]->id, $businessesByPrice[50000]->id],
            'above-50000' => [$businessesByPrice[50001]->id],
        ];

        foreach ($expectedIds as $band => $ids) {
            $filtered = $this->get(route('umkm.index', ['category' => 'kuliner', 'price_band' => $band]))
                ->assertOk()->assertSee('value="'.$band.'" selected', false);
            $this->assertEqualsCanonicalizing($ids, $filtered->viewData('businesses')->modelKeys(), $band);
        }
    }

    public function test_price_band_pagination_retains_combined_search_and_filters(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);

        foreach (range(1, 10) as $index) {
            $business = $this->publish($category, [
                'name' => 'Warung Band '.$index,
                'district' => 'Cimalaka',
            ]);
            UmkmProduct::factory()->for($business)->create([
                'name' => 'Menu '.$index,
                'kind' => 'food',
                'price_rupiah' => 15000,
                'status' => 'published',
                'is_available' => true,
            ]);
        }

        $filters = [
            'category' => 'kuliner',
            'q' => 'Warung Band',
            'district' => 'Cimalaka',
            'product_kind' => 'food',
            'price_band' => '10000-25000',
        ];
        $first = $this->get(route('umkm.index', $filters))->assertOk()->viewData('businesses');

        $this->assertSame(10, $first->total());
        $this->assertCount(9, $first->items());
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $nextQuery);
        $this->assertEqualsCanonicalizing($filters + ['page' => '2'], $nextQuery);
        $second = $this->get($first->nextPageUrl())->assertOk()->viewData('businesses');
        $this->assertSame(2, $second->currentPage());
        $this->assertCount(1, $second->items());
    }

    public function test_live_pnseafood_links_to_its_existing_detail_but_the_fixture_has_no_links(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = $this->publish($category, [
            'slug' => 'pnseafood-publik',
            'name' => 'PNSEAFOOD',
            'district' => 'Tanjungsari',
            'contact_phone' => '0812-3456-7890',
        ]);
        $liveUrl = route('umkm.index', ['category' => 'kuliner']);
        $detailUrl = route('umkm.show', $business->slug);

        $this->get($liveUrl)->assertOk()->assertSee('href="'.$detailUrl.'"', false);
        $this->get($detailUrl)->assertOk()->assertViewIs('umkm.show')->assertViewHas('isPreview', false)
            ->assertDontSeeText('Menu & Produk Unggulan Toko');
        $this->get($liveUrl.'&preview=figma')->assertOk()
            ->assertSeeText('PNSEAFOOD Tanjungsari')
            ->assertDontSee('href="'.$detailUrl.'"', false)
            ->assertDontSee('href="https://wa.me/', false);
    }

    #[TestWith([null], 'missing phone')]
    #[TestWith(['javascript:alert(1)'], 'invalid phone')]
    public function test_unusable_whatsapp_is_disabled_and_business_text_is_escaped(?string $phone): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $this->publish($category, [
            'name' => '<strong>Warung</strong>',
            'summary' => '<img src=x onerror=alert(1)>',
            'contact_phone' => $phone,
        ]);

        $this->get(route('umkm.index', ['category' => 'kuliner']))->assertOk()
            ->assertSee('&lt;strong&gt;Warung&lt;/strong&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('href="https://wa.me/', false);
    }

    #[TestWith([null], 'missing category')]
    #[TestWith(['inactive'], 'inactive category')]
    #[TestWith(['destination'], 'wrong category type')]
    public function test_unavailable_canonical_category_uses_existing_validation(?string $state): void
    {
        if ($state === 'inactive') {
            Category::factory()->umkm()->create(['slug' => 'kuliner', 'is_active' => false]);
        } elseif ($state === 'destination') {
            Category::factory()->destination()->create(['slug' => 'kuliner']);
        }

        $this->getJson(route('umkm.index', ['category' => 'kuliner', 'preview' => 'figma']))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_canonical_category_links_from_directory_and_handles_empty_and_search_reset(): void
    {
        $alias = Category::factory()->umkm()->create(['slug' => 'kuliner-alias', 'name' => 'Kuliner']);
        Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $canonicalUrl = route('umkm.index', ['category' => 'kuliner']);

        $this->get(route('kategori.index'))->assertOk()->assertSee('href="'.$canonicalUrl.'"', false);
        $this->get(route('umkm.index', ['category' => $alias->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index');
        $this->get($canonicalUrl)->assertOk()->assertViewIs('catalog.index')
            ->assertSeeText('Belum ada usaha kuliner yang dipublikasikan')
            ->assertSeeText('Filter')
            ->assertSeeText('Belum ada opsi filter yang tersedia')
            ->assertSee('disabled', false);
        $this->get($canonicalUrl.'&q=tidak-ada')->assertOk()->assertSeeText('Data tidak ditemukan')
            ->assertSee('href="'.$canonicalUrl.'">Reset pencarian', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_name_search_keeps_the_canonical_category_on_nine_item_pages(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $other = Category::factory()->umkm()->create();
        $this->publish($other, ['name' => 'Warung Luar Kategori']);
        $this->publish($category, ['name' => 'Dapur Uji', 'summary' => 'Warung disebut hanya dalam ringkasan.']);
        foreach (range(1, 10) as $number) {
            $this->publish($category, ['name' => 'Warung Uji '.$number]);
        }

        $filters = ['category' => 'kuliner', 'q' => 'Warung'];
        $response = $this->get(route('umkm.index', $filters + ['preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')->assertViewHas('isPreview', false)
            ->assertSee('name="category" value="kuliner"', false)
            ->assertSee('aria-label="Halaman katalog usaha kuliner"', false)
            ->assertSee('rel="next"', false)
            ->assertDontSeeText('Warung Luar Kategori')
            ->assertDontSeeText('Dapur Uji');

        $businesses = $response->viewData('businesses');
        $this->assertSame(10, $businesses->total());
        $this->assertCount(9, $businesses->items());
        $this->get($businesses->nextPageUrl())->assertOk()->assertSeeText('Warung Uji 1')->assertDontSeeText('Warung Uji 10');
        $this->get(route('umkm.index', ['category' => 'kuliner', 'page' => 2, 'preview' => 'figma']))
            ->assertOk()->assertViewHas('isPreview', false);
        $this->get(route('umkm.index', $filters + ['page' => 3]))->assertNotFound();
    }

    public function test_fixture_photos_have_no_public_route_or_public_copy(): void
    {
        foreach (['pnseafood', 'bungkerng', 'saung-teko', 'sate-iting', 'citengah', 'kopi-geulis'] as $photo) {
            $path = 'images/kuliner-catalog/preview/'.$photo.'.webp';
            $this->assertFileExists(resource_path($path));
            $this->assertFileDoesNotExist(public_path($path));
            $this->get('/'.$path)->assertNotFound();
            $this->get('/resources/'.$path)->assertNotFound();
        }
    }

    /** @param array<string, mixed> $attributes */
    private function publish(Category $category, array $attributes): Umkm
    {
        return Umkm::factory()->for($category)->create($attributes + [
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }
}

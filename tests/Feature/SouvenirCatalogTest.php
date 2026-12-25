<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\UmkmProduct;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class SouvenirCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_figma_preview_is_explicit_private_and_disables_contact_actions(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);

        $this->get(route('umkm.index', ['category' => $category->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.oleh-oleh')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeInOrder(['Sentra Ubi Cilembu Al-Barokah', 'Tahu Sumedang Bungkeng Box Tradisional', 'Opak Ketan Conggeang Juara', 'Kopi Buhun Tampomas', 'Oncom Pasir Reungit Khas Sumedang', 'Salak Manis Bongkok'])
            ->assertSee('Rp 20.000')
            ->assertSee('data:image/webp;base64,', false)
            ->assertSee('disabled aria-label="WhatsApp belum tersedia"', false)
            ->assertSee('disabled aria-label="Rute belum tersedia"', false)
            ->assertDontSee('https://wa.me/')
            ->assertDontSee('https://www.google.com/maps/search/');
        $this->assertDatabaseCount('umkms', 0);
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_live_catalog_uses_public_business_data_and_verified_action_urls(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $business = $this->published($category, [
            'name' => 'Toko Publik',
            'address' => 'Jalan Pasar',
            'district' => 'Pamulihan',
            'summary' => 'Ringkasan usaha dari katalog.',
            'contact_phone' => '0812-3456-7890',
            'latitude' => -6.85,
            'longitude' => 107.92,
        ]);
        UmkmImage::factory()->for($business)->create(['path' => 'umkm/toko-publik.webp']);
        Umkm::factory()->for($category)->create(['name' => 'Toko Pribadi']);

        $this->get(route('umkm.index', ['category' => $category->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')
            ->assertSeeText('Toko Publik')
            ->assertSeeText('Jalan Pasar, Pamulihan')
            ->assertSeeText('Ringkasan usaha dari katalog.')
            ->assertSee('umkm/toko-publik.webp')
            ->assertSee(route('umkm.show', $business->slug))
            ->assertSee('href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=-6.8500000%2C107.9200000" target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSeeText('Toko Pribadi')
            ->assertDontSeeText('24+ Toko & Sentra Buah Tangan')
            ->assertDontSeeText('Produk Asli UMKM')
            ->assertDontSeeText('Bisa Kirim Luar Kota')
            ->assertDontSeeText('Rp 20.000')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    public function test_souvenir_catalog_filters_by_public_product_kind_location_and_price(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $match = $this->published($category, ['name' => 'Toko Oleh-Oleh', 'district' => 'Pamulihan']);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Opak Conggeang', 'kind' => 'other', 'price_rupiah' => 18000,
            'status' => 'published', 'is_available' => true,
        ]);
        $otherDistrict = $this->published($category, ['name' => 'Toko Kecamatan Lain', 'district' => 'Cimalaka']);
        UmkmProduct::factory()->for($otherDistrict)->create([
            'name' => 'Opak Cimalaka', 'kind' => 'other', 'price_rupiah' => 18000,
            'status' => 'published', 'is_available' => true,
        ]);
        $otherKind = $this->published($category, ['name' => 'Toko Minuman', 'district' => 'Pamulihan']);
        UmkmProduct::factory()->for($otherKind)->create([
            'name' => 'Kopi Buhun', 'kind' => 'drink', 'price_rupiah' => 18000,
            'status' => 'published', 'is_available' => true,
        ]);
        UmkmProduct::factory()->for($match)->create([
            'name' => 'Opak di luar rentang', 'kind' => 'other', 'price_rupiah' => 45000,
            'status' => 'published', 'is_available' => true,
        ]);

        $response = $this->get(route('umkm.index', [
            'category' => 'oleh-oleh',
            'q' => 'Opak Conggeang',
            'district' => 'Pamulihan',
            'product_kind' => 'other',
            'price_band' => '10000-25000',
            'price_min' => 15000,
            'price_max' => 20000,
        ]))->assertOk()->assertSeeText('Toko Oleh-Oleh')
            ->assertDontSeeText('Toko Kecamatan Lain')->assertDontSeeText('Toko Minuman')
            ->assertSee('value="other" selected', false)
            ->assertSee('value="Pamulihan" selected', false)
            ->assertSee('value="10000-25000" selected', false)
            ->assertSee('placeholder="Cari produk oleh-oleh Sumedang..."', false)
            ->assertSeeText('Filter')->assertSeeText('Reset Filter')->assertSeeText('Terapkan Filter');

        $this->assertSame([$match->id], $response->viewData('businesses')->modelKeys());
        $options = $response->viewData('filterOptions');
        $this->assertSame(['Cimalaka', 'Pamulihan'], $options['districts']);
        $this->assertEqualsCanonicalizing(['other', 'drink'], array_column($options['productKinds'], 'value'));
        $this->assertSame(['10000-25000', '25000-50000'], array_column($options['priceBands'], 'value'));
        $this->assertSame(['min' => 18000, 'max' => 45000], $options['priceRange']);
    }

    #[TestWith([null, null, null], 'missing values')]
    #[TestWith(['javascript:alert(1)', 91, 181], 'invalid values')]
    public function test_live_catalog_escapes_business_text_and_disables_unusable_urls(?string $phone, ?int $latitude, ?int $longitude): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $this->published($category, [
            'name' => '<script>alert(2)</script>',
            'address' => '<b>Pasar</b>',
            'summary' => '<img src=x onerror=alert(3)>',
            'contact_phone' => $phone,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        $this->get(route('umkm.index', ['category' => $category->slug]))->assertOk()
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;Pasar&lt;/b&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(3)&gt;', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(3)>', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('href="https://wa.me/', false)
            ->assertDontSee('href="https://www.google.com/maps/search/', false);
    }

    #[TestWith([null], 'missing')]
    #[TestWith([false], 'inactive')]
    #[TestWith([true], 'wrong type')]
    public function test_missing_inactive_and_wrong_type_categories_use_existing_validation(?bool $wrongType): void
    {
        if ($wrongType === true) {
            Category::factory()->destination()->create(['slug' => 'oleh-oleh']);
        } elseif ($wrongType === false) {
            Category::factory()->umkm()->create(['slug' => 'oleh-oleh', 'is_active' => false]);
        }

        $this->getJson(route('umkm.index', ['category' => 'oleh-oleh', 'preview' => 'figma']))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_special_view_requires_the_exact_slug_and_handles_empty_results(): void
    {
        Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $other = Category::factory()->umkm()->create(['name' => 'Oleh-Oleh', 'slug' => 'oleh-oleh-lain']);

        $this->get(route('umkm.index'))->assertOk()->assertViewIs('catalog.index');
        $this->get(route('umkm.index', ['category' => $other->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index');

        $url = route('umkm.index', ['category' => 'oleh-oleh']);
        $this->get($url)->assertOk()->assertViewIs('catalog.index')
            ->assertSeeText('Belum ada usaha oleh-oleh yang dipublikasikan')
            ->assertSeeText('Filter')
            ->assertSeeText('Belum ada opsi filter yang tersedia')
            ->assertSee('disabled', false);
        $this->get($url.'&q=tidak-ada')->assertOk()->assertSeeText('Data tidak ditemukan')
            ->assertSee('href="'.$url.'">Reset pencarian', false);
    }

    public function test_name_search_paginates_nine_and_keeps_the_souvenir_category(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $other = Category::factory()->umkm()->create();
        $this->published($other, ['name' => 'Ubi Luar Kategori']);
        $this->published($category, ['name' => 'Toko Tanpa Kata Kunci']);
        foreach (range(1, 10) as $number) {
            $this->published($category, ['name' => 'Ubi '.$number]);
        }

        $filters = ['category' => $category->slug, 'q' => 'Ubi'];
        $response = $this->get(route('umkm.index', $filters + ['preview' => 'figma']))
            ->assertOk()->assertViewIs('catalog.index')->assertViewHas('isPreview', false)
            ->assertDontSeeText('Ubi Luar Kategori')
            ->assertSee('name="category" value="oleh-oleh"', false)
            ->assertSee('rel="next"', false);
        $businesses = $response->viewData('businesses');
        $this->assertSame(10, $businesses->total());
        $this->assertCount(9, $businesses->items());

        $this->get($businesses->nextPageUrl())->assertOk()->assertViewIs('catalog.index')
            ->assertSeeText('Ubi 1')->assertDontSeeText('Ubi 10');
        $this->get(route('umkm.index', $filters + ['page' => 3]))->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function published(Category $category, array $attributes): Umkm
    {
        return Umkm::factory()->for($category)->create($attributes + [
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }
}

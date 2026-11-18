<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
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
            ->assertOk()->assertViewIs('umkm.kuliner')
            ->assertSeeText('Warung Publik')
            ->assertSeeText('Jalan Pasar, Cimalaka')
            ->assertSeeText('Hidangan warung dari katalog.')
            ->assertSee('umkm/warung-publik.webp')
            ->assertSeeText('Harga belum tersedia')
            ->assertSeeText('Menampilkan 1 usaha kuliner')
            ->assertSeeText('Urutan: Terbaru')
            ->assertSee('placeholder="Cari nama usaha kuliner..."', false)
            ->assertSee('href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="'.route('umkm.show', 'warung-publik').'"', false)
            ->assertSeeText('Detail Kuliner')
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
        $this->get($detailUrl)->assertOk()->assertViewIs('umkm.show-kuliner')->assertViewHas('isPreview', false);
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
            ->assertDontSee('href="https://wa.me/', false)
            ->assertSee('disabled aria-label="Hubungi WA belum tersedia"', false);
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
            ->assertOk()->assertViewIs('umkm.index');
        $this->get($canonicalUrl)->assertOk()->assertViewIs('umkm.kuliner')
            ->assertSeeText('Belum ada usaha kuliner yang dipublikasikan');
        $this->get($canonicalUrl.'&q=tidak-ada')->assertOk()->assertSeeText('Usaha kuliner tidak ditemukan')
            ->assertSee('href="'.$canonicalUrl.'">Reset pencarian', false)
            ->assertSee('href="'.$canonicalUrl.'" aria-current="true">Semua', false);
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
            ->assertOk()->assertViewIs('umkm.kuliner')->assertViewHas('isPreview', false)
            ->assertSee('name="category" value="kuliner"', false)
            ->assertSee('aria-label="Halaman katalog kuliner"', false)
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

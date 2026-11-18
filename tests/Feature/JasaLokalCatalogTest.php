<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class JasaLokalCatalogTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_figma_preview_is_private_and_uses_six_inactive_fixtures(string $environment): void
    {
        $this->app->instance('env', $environment);
        Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);

        $this->get(route('umkm.index', ['category' => 'jasa-lokal', 'preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.jasa-lokal')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeTextInOrder([
                'Pemandu Budaya Pasundan',
                'Sumedang Overland Tour & Travel',
                'Rental Mobil Tampomas Jaya',
                'Lensa Pasundan Fotografi & Drone',
                'Dapur Kastrol Katering Liwet Sunda',
                'Sanggar Seni Kuda Renggong Mekar Asri',
            ])
            ->assertSeeText('Menampilkan 6 jasa')
            ->assertSeeText('Rp 200.000')
            ->assertSee('data:image/webp;base64,', false)
            ->assertSee('disabled aria-label="Hubungi WA belum tersedia"', false)
            ->assertSee('disabled aria-label="Detail Layanan belum tersedia"', false)
            ->assertSee('disabled aria-label="Daftar penyedia jasa belum tersedia"', false)
            ->assertSee('disabled aria-label="Pemandu Wisata — filter belum tersedia"', false)
            ->assertDontSee('href="https://wa.me/', false);

        $this->assertDatabaseCount('umkms', 0);
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_catalog_uses_published_provider_data_and_ignores_preview_in_public_environments(string $environment): void
    {
        $this->app->instance('env', $environment);
        $category = Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);
        $provider = $this->publish($category, [
            'name' => 'Pemandu Publik',
            'slug' => 'pemandu-publik',
            'summary' => 'Tur budaya dari penyedia.',
            'address' => 'Jalan Pasar',
            'district' => 'Sumedang Selatan',
            'contact_phone' => '0812-3456-7890',
        ]);
        UmkmImage::factory()->for($provider)->create(['path' => 'umkm/foto-pemandu.webp']);
        $draft = Umkm::factory()->for($category)->create(['name' => 'Pemandu Privat']);

        $this->get(route('umkm.index', ['category' => 'jasa-lokal', 'preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.jasa-lokal')
            ->assertSeeText('Pemandu Publik')
            ->assertSeeText('Jalan Pasar, Sumedang Selatan')
            ->assertSeeText('Tur budaya dari penyedia.')
            ->assertSee('umkm/foto-pemandu.webp')
            ->assertSeeText('Tarif belum tersedia')
            ->assertSeeText('Menampilkan 1 penyedia')
            ->assertSeeText('Daftar Penyedia Jasa')
            ->assertSee('placeholder="Cari nama penyedia jasa..."', false)
            ->assertSee('href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="'.route('umkm.show', 'pemandu-publik').'"', false)
            ->assertDontSeeText('Pemandu Privat')
            ->assertDontSeeText('12+ Layanan Terverifikasi')
            ->assertDontSeeText('Daftar Rekomendasi Jasa')
            ->assertDontSeeText('Rp 200.000')
            ->assertDontSeeText('88 ulasan')
            ->assertDontSee('data:image/webp;base64,', false);

        $this->get(route('umkm.show', $provider->slug))->assertOk()->assertViewIs('umkm.show');
        $this->get(route('umkm.show', $draft->slug))->assertNotFound();
    }

    #[TestWith([null], 'missing phone')]
    #[TestWith(['javascript:alert(1)'], 'invalid phone')]
    public function test_unusable_whatsapp_is_disabled_and_provider_text_is_escaped(?string $phone): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);
        $this->publish($category, [
            'name' => '<strong>Pemandu</strong>',
            'summary' => '<img src=x onerror=alert(1)>',
            'contact_phone' => $phone,
        ]);

        $this->get(route('umkm.index', ['category' => 'jasa-lokal']))->assertOk()
            ->assertSee('&lt;strong&gt;Pemandu&lt;/strong&gt;', false)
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
            Category::factory()->umkm()->create(['slug' => 'jasa-lokal', 'is_active' => false]);
        } elseif ($state === 'destination') {
            Category::factory()->destination()->create(['slug' => 'jasa-lokal']);
        }

        $this->getJson(route('umkm.index', ['category' => 'jasa-lokal', 'preview' => 'figma']))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_directory_prefers_the_canonical_slug_and_alternate_slug_uses_the_general_view(): void
    {
        $alias = Category::factory()->umkm()->create(['slug' => 'jasa-lokal-alias', 'name' => 'Jasa Lokal']);
        Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);
        $categoryUrl = route('umkm.index', ['category' => 'jasa-lokal']);

        $this->get(route('kategori.index'))->assertOk()->assertSee('href="'.$categoryUrl.'"', false);
        $this->get(route('umkm.index', ['category' => $alias->slug, 'preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.index');
        $this->get($categoryUrl)->assertOk()->assertSeeText('Belum ada penyedia jasa yang dipublikasikan');
        $this->get($categoryUrl.'&q=tidak-ada')->assertOk()->assertSeeText('Penyedia jasa tidak ditemukan')
            ->assertSee('href="'.$categoryUrl.'">Reset pencarian', false);
    }

    public function test_name_search_keeps_the_canonical_category_on_nine_item_pages(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'jasa-lokal']);
        $other = Category::factory()->umkm()->create();
        $this->publish($other, ['name' => 'Pemandu Luar Kategori']);
        $this->publish($category, ['name' => 'Transportasi Uji', 'summary' => 'Pemandu disebut hanya dalam ringkasan.']);
        foreach (range(1, 10) as $number) {
            $this->publish($category, ['name' => 'Pemandu Uji '.$number]);
        }

        $filters = ['category' => 'jasa-lokal', 'q' => 'Pemandu'];
        $response = $this->get(route('umkm.index', $filters + ['preview' => 'figma']))
            ->assertOk()->assertViewIs('umkm.jasa-lokal')->assertViewHas('isPreview', false)
            ->assertSee('name="category" value="jasa-lokal"', false)
            ->assertSee('aria-label="Halaman katalog jasa lokal"', false)
            ->assertSee('rel="next"', false)
            ->assertDontSeeText('Pemandu Luar Kategori')
            ->assertDontSeeText('Transportasi Uji');

        $businesses = $response->viewData('businesses');
        $this->assertSame(10, $businesses->total());
        $this->assertCount(9, $businesses->items());
        $this->get($businesses->nextPageUrl())->assertOk()->assertSeeText('Pemandu Uji 1')->assertDontSeeText('Pemandu Uji 10');
        $this->get(route('umkm.index', ['category' => 'jasa-lokal', 'page' => 2, 'preview' => 'figma']))
            ->assertOk()->assertViewHas('isPreview', false);
        $this->get(route('umkm.index', $filters + ['page' => 3]))->assertNotFound();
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

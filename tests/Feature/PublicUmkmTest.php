<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\User;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PublicUmkmTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_generic_catalog_uses_the_public_v2_shell_and_keeps_its_empty_state(): void
    {
        $this->get(route('umkm.index'))->assertOk()->assertViewIs('catalog.index')->assertSee('es-v2--public')
            ->assertSee('Belum ada UMKM yang dipublikasikan');
    }

    public function test_catalog_searches_by_name_and_filters_active_umkm_categories(): void
    {
        $category = Category::factory()->umkm()->create();
        $match = $this->published(['category_id' => $category->id, 'name' => 'Kriya 100% Bambu']);
        $this->published(['category_id' => $category->id, 'name' => 'Kriya 100 Bambu']);
        $this->published(['name' => 'Kriya 100% Anyaman']);

        $response = $this->get(route('umkm.index', ['q' => ' 100% ', 'category' => $category->slug]))
            ->assertOk()->assertViewIs('catalog.index')->assertSeeText($match->name)->assertSeeText($category->name)
            ->assertSeeText($match->district)->assertSee('href="'.route('umkm.show', $match->slug).'"', false)
            ->assertSeeText('Kategori usaha')
            ->assertSee('value="'.$category->slug.'" selected', false)
            ->assertSee('href="'.route('umkm.index').'">Reset pencarian', false);

        $this->assertSame([$match->id], $response->viewData('businesses')->modelKeys());
        $this->assertTrue($response->viewData('businesses')->first()->relationLoaded('images'));
        $this->assertTrue($response->viewData('businesses')->first()->relationLoaded('category'));

        $this->get(route('umkm.index', ['q' => 'tidak-ada-hasil']))->assertOk()->assertSee('Data tidak ditemukan');
    }

    public function test_catalog_validates_search_category_and_page(): void
    {
        $tourism = Category::factory()->destination()->create();
        $inactive = Category::factory()->umkm()->create(['is_active' => false]);

        foreach ([$tourism->slug, $inactive->slug, '../kategori'] as $category) {
            $this->get(route('umkm.index', ['category' => $category, 'q' => ['invalid'], 'page' => 0]))
                ->assertRedirect(route('umkm.index'))->assertSessionHasErrors(['category', 'q', 'page']);
        }

        $this->get(route('umkm.index', ['q' => str_repeat('a', 101)]))
            ->assertRedirect(route('umkm.index'))->assertSessionHasErrors('q');
    }

    public function test_catalog_paginates_nine_results_and_keeps_valid_filters(): void
    {
        $this->freezeTime();
        $category = Category::factory()->umkm()->create();
        $businesses = Umkm::factory()->count(10)->for($category)->create([
            'name' => 'Kriya Contoh', 'district' => 'Cimalaka', 'status' => 'published', 'published_at' => now(),
        ]);
        $filters = ['q' => 'Kriya', 'category' => $category->slug, 'district' => 'Cimalaka'];

        $first = $this->get(route('umkm.index', $filters + ['unused' => 'omit']))->assertOk()->viewData('businesses');
        $second = $this->get(route('umkm.index', $filters + ['page' => 2]))->assertOk()->viewData('businesses');

        $this->assertSame($businesses->reverse()->take(9)->values()->modelKeys(), $first->modelKeys());
        $this->assertSame([$businesses->first()->id], $second->modelKeys());
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $nextQuery);
        $this->assertSame($filters + ['page' => '2'], $nextQuery);
        $this->get(route('umkm.index', $filters + ['page' => 3]))->assertNotFound();
    }

    public function test_detail_displays_ordered_images_location_contact_and_hours(): void
    {
        $business = $this->published([
            'address' => 'Alamat demonstrasi',
            'contact_phone' => '0812-3456-7890',
            'website_url' => 'https://example.test/profil',
            'latitude' => -6.85,
            'longitude' => 107.92,
            'opening_hours' => ['monday' => ['open' => '08:00', 'close' => '17:00']],
        ]);
        UmkmImage::factory()->for($business)->create(['path' => 'umkms/gallery.webp', 'sort_order' => 2]);
        UmkmImage::factory()->for($business)->create(['path' => 'umkms/cover.jpg', 'sort_order' => 1]);

        $this->get(route('umkm.show', $business->slug))->assertOk()->assertViewIs('umkm.show')
            ->assertSee($business->name)->assertSee($business->description)->assertSee($business->category->name)
            ->assertSee('Alamat demonstrasi')->assertSee($business->district)->assertSee('0812-3456-7890')
            ->assertSeeInOrder(['/storage/umkms/cover.jpg', '/storage/umkms/gallery.webp'])
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('href="https://example.test/profil"', false)
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=-6.8500000%2C107.9200000"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => $business->category->slug]).'" aria-label="Kembali ke katalog usaha"', false)
            ->assertSeeText('Foto 1 dari 2')
            ->assertSeeText('Katalog produk dan menu belum tersedia.')
            ->assertSeeText('Belum ada rating')
            ->assertSee('Senin')->assertSee('08:00')->assertSee('17:00');
        $this->assertStringNotContainsString('es-detail-scrollport', $this->get(route('umkm.show', $business->slug))->getContent());
        $this->get(route('umkm.show', $business->slug))->assertSeeInOrder([
            'Ulasan Pengunjung',
            'Rute Maps',
            'Hubungi via WhatsApp',
        ], false);
    }

    public function test_detail_displays_monday_closed_after_partner_save(): void
    {
        $business = $this->published([
            'opening_hours' => [
                'monday' => ['closed' => true],
                'tuesday' => ['open' => '08:00', 'close' => '17:00'],
                'sunday' => ['closed' => true],
            ],
        ]);

        $html = $this->get(route('umkm.show', $business->slug))
            ->assertOk()
            ->assertSeeText('Jam Operasional')
            ->assertSeeText('Senin')
            ->assertSeeText('Minggu')
            ->assertSeeText('Tutup')
            ->getContent();

        $this->assertStringContainsString('es-detail__hours', $html);
        $this->assertStringNotContainsString('es-detail__schedule', $html);
        $this->assertTrue(
            strpos($html, 'es-detail__overview') < strpos($html, 'es-detail__hours')
        );
    }

    public function test_catalog_and_detail_hide_nonpublic_businesses(): void
    {
        $this->freezeTime();
        $visible = $this->published();
        $deleted = $this->published();
        $deleted->delete();
        $hidden = [
            $deleted,
            Umkm::factory()->create(),
            $this->published(['status' => 'archived']),
            $this->published(['published_at' => null]),
            $this->published(['published_at' => now()->addDay()]),
            $this->published(['category_id' => Category::factory()->umkm()->create(['is_active' => false])->id]),
            $this->published(['category_id' => Category::factory()->destination()->create()->id]),
        ];
        $invalidDate = $this->published();
        $invalidDate->getConnection()->table('umkms')->where('id', $invalidDate->id)
            ->update(['published_at' => '2025-02-30 12:00:00']);
        $hidden[] = $invalidDate;

        $response = $this->get(route('umkm.index'))->assertOk();

        $this->assertSame([$visible->id], $response->viewData('businesses')->modelKeys());
        foreach ($hidden as $business) {
            $this->get(route('umkm.show', $business->slug))->assertNotFound();
        }
    }

    public function test_invalid_slugs_and_public_writes_are_rejected(): void
    {
        $business = $this->published();

        $this->get('/umkm/UNKNOWN_slug')->assertNotFound();
        $this->get('/umkm/'.str_repeat('a', 181))->assertNotFound();
        $this->get('/umkm/tidak-ada')->assertNotFound();
        $this->post(route('umkm.index'))->assertMethodNotAllowed();
        $this->delete(route('umkm.show', $business->slug))->assertMethodNotAllowed();

        $this->assertNotSoftDeleted($business);
    }

    public function test_public_output_escapes_text_and_omits_invalid_urls(): void
    {
        $text = '<b>Konten uji</b>';
        $business = $this->published([
            'name' => $text, 'summary' => $text, 'description' => $text, 'address' => $text, 'district' => $text,
            'contact_phone' => '081234567890 ext 1', 'website_url' => 'javascript:alert(1)',
            'latitude' => 91, 'longitude' => 107,
            'opening_hours' => ['monday' => $text],
        ]);
        UmkmImage::factory()->for($business)->create(['disk' => 'local', 'path' => 'private.jpg', 'sort_order' => 0]);
        UmkmImage::factory()->for($business)->create(['path' => '../traversal.jpg', 'sort_order' => 1]);
        UmkmImage::factory()->for($business)->create([
            'path' => 'umkms/safe.jpg', 'sort_order' => 2, 'alt_text' => $text, 'caption' => $text,
        ]);

        $this->get(route('umkm.show', $business->slug))->assertOk()
            ->assertSee('<title>&lt;b&gt;Konten uji&lt;/b&gt;', false)
            ->assertSee($text)->assertDontSee($text, false)
            ->assertSee('/storage/umkms/safe.jpg')
            ->assertDontSee('private.jpg')->assertDontSee('traversal.jpg')
            ->assertDontSee('javascript:alert(1)')->assertDontSee('https://wa.me/')->assertDontSee('Lihat di Google Maps');

        $this->get(route('umkm.index', ['q' => $text]))->assertOk()
            ->assertSee($text)->assertDontSee($text, false);
    }

    public function test_detail_normalizes_international_mobile_numbers_and_omits_missing_optional_fields(): void
    {
        $business = $this->published(['contact_phone' => '+62 (812) 3456-7890']);
        $other = $this->published(['contact_phone' => '6281234567890']);
        $empty = $this->published();

        foreach ([$business, $other] as $entry) {
            $this->get(route('umkm.show', $entry->slug))->assertOk()
                ->assertSee('href="https://wa.me/6281234567890"', false);
        }

        $this->get(route('umkm.show', $empty->slug))->assertOk()
            ->assertSee('Foto belum tersedia')->assertDontSee('Hubungi via WhatsApp')
            ->assertDontSee('Lihat di Google Maps')->assertDontSee('Jam operasional');
    }

    public function test_public_contact_does_not_use_account_fields_or_invalid_phone_data(): void
    {
        $owner = User::factory()->create(['email' => 'owner-private@example.test']);
        $business = $this->published(['owner_id' => $owner->id, 'contact_phone' => 'private@example.test']);

        $this->get(route('umkm.show', $business->slug))->assertOk()
            ->assertSeeText('Kontak publik belum tersedia.')
            ->assertDontSee($owner->email)
            ->assertDontSee($business->contact_phone)
            ->assertDontSee('https://wa.me/');
    }

    /** @param array<string, mixed> $attributes */
    private function published(array $attributes = []): Umkm
    {
        return Umkm::factory()->create(array_replace(['status' => 'published', 'published_at' => now()], $attributes));
    }
}

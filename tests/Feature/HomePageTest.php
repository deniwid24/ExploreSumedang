<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\User;
use Dom\HTMLDocument;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_public_home_follows_the_v2_section_order(): void
    {
        config(['partner-registration.enabled' => false]);

        $this->get(route('home'))->assertOk()->assertViewIs('home')
            ->assertSeeInOrder([
                'role="search"', 'aria-label="Kategori utama"', 'Jelajahi Pesona Sumedang', 'Tanya Bino AI',
                'Rekomendasi Pilihan', 'Belum ada rekomendasi', 'Promosikan usaha Anda',
            ], false)
            ->assertSee('Pendaftaran mitra belum dibuka.')
            ->assertDontSee('Tahukah Anda?')
            ->assertDontSee('Portal Resmi')
            ->assertDontSee('/mahasiswa')
            ->assertDontSee('KampusData')
            ->assertDontSee(route('register'));
    }

    public function test_home_uses_distinct_public_record_identities_and_their_own_media_without_mock_ratings(): void
    {
        $culinary = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $tourism = Destination::factory()->create([
            'name' => 'Nabawadatala', 'district' => 'Citengah', 'status' => 'published', 'published_at' => now(),
        ]);
        $business = Umkm::factory()->for($culinary)->create([
            'name' => 'PNSEAFOOD', 'district' => 'Tanjungsari', 'status' => 'published', 'published_at' => now(),
        ]);
        UmkmImage::factory()->for($business)->create(['disk' => 'local', 'path' => 'umkm/private-photo.webp']);
        UmkmImage::factory()->for($business)->create(['path' => 'umkm/attached-photo.webp', 'sort_order' => 1]);
        Umkm::factory()->for($culinary)->create(['name' => 'Usaha Draf']);
        Umkm::factory()->for($culinary)->create(['name' => 'Usaha Diarsipkan', 'status' => 'archived', 'published_at' => now()->subDay()]);

        $response = $this->get(route('home'))->assertOk()
            ->assertSee(route('umkm.show', $business->slug))
            ->assertSee(route('wisata.show', $tourism->slug))
            ->assertSee('umkm/attached-photo.webp')
            ->assertDontSee('umkm/private-photo.webp')
            ->assertSee('Foto belum tersedia')
            ->assertDontSee('images/home/pnseafood.webp')
            ->assertDontSee('images/home/nabawadatala.webp')
            ->assertDontSee('Usaha Draf')
            ->assertDontSee('Usaha Diarsipkan')
            ->assertDontSee('120+ ulasan')
            ->assertDontSee('Terverifikasi');

        $cards = $response->viewData('cards');
        $this->assertSame(['destination', 'umkm'], $cards->pluck('objectType')->all());
        $this->assertSame([$tourism->id, $business->id], $cards->pluck('objectId')->all());
    }

    public function test_partner_cta_uses_availability_and_only_links_to_partner_registration(): void
    {
        config([
            'partner-registration.enabled' => true,
            'partner-registration.terms_version' => 'test-v2',
            'partner-registration.terms_url' => 'https://example.test/terms',
            'partner-registration.category_slugs.umkm' => ['kuliner'],
        ]);

        $href = 'href="'.route('partner-applications.create').'"';
        $this->get(route('home'))->assertOk()->assertDontSee($href, false);
        Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $this->get(route('home'))->assertOk()
            ->assertSee($href, false)->assertSeeText('Daftar Mitra')
            ->assertDontSee('href="'.route('register').'"', false);

        config(['partner-registration.terms_url' => 'http://example.test/terms']);
        $this->get(route('home'))->assertOk()->assertDontSee($href, false);
        config(['partner-registration.terms_url' => 'https://example.test/terms']);
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()
            ->assertDontSee($href, false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_v2_primary_navigation_links_track_the_active_page(): void
    {
        foreach (['kuliner', 'oleh-oleh', 'kerajinan'] as $slug) {
            Category::factory()->umkm()->create(['slug' => $slug]);
        }
        $links = [
            'Beranda' => route('home'),
            'Kategori' => route('kategori.index'),
            'Bino AI' => route('bino-ai.index'),
            'Tentang Kami' => route('about.index'),
            'Wisata' => route('wisata.index'),
            'Kuliner' => route('umkm.index', ['category' => 'kuliner']),
            'Oleh-Oleh' => route('umkm.index', ['category' => 'oleh-oleh']),
            'Kerajinan' => route('umkm.index', ['category' => 'kerajinan']),
        ];

        foreach (['Beranda', 'Kategori', 'Wisata', 'Kuliner', 'Oleh-Oleh', 'Kerajinan'] as $current) {
            $response = $this->get($links[$current])->assertOk()->assertDontSee('explore-home');
            $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
            $navigation = $document->querySelector('nav[aria-label="Navigasi utama"]');
            $this->assertNotNull($navigation, $current);

            $actual = [];
            foreach ($navigation->querySelectorAll('a') as $link) {
                $actual[trim($link->textContent)] = $link->getAttribute('href');
            }

            $active = $navigation->querySelectorAll('[aria-current="page"]');
            $this->assertSame($links, $actual, $current);
            $this->assertCount(1, $active, $current);
            $this->assertSame($current, trim($active->item(0)->textContent), $current);
        }
    }
}

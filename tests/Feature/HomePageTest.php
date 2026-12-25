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
                'Rekomendasi Pilihan', 'Belum ada rekomendasi', 'Tahukah Anda?', 'Video Promosi',
                'Kenali wisata, kuliner, oleh-oleh, dan kerajinan Sumedang.', 'Ingin Usaha Anda Lebih Terkenal?',
                'Bagaimana Cara Kerja ExploreSumedang?', 'Untuk Pengunjung', 'Tidak perlu login untuk menjelajah!',
                'Mulai Jelajahi', 'Untuk Mitra', 'Daftar Menjadi Mitra',
            ], false)
            ->assertSeeText('Tahukah Anda?')
            ->assertSee('<video', false)
            ->assertSee('controls', false)
            ->assertSee('muted', false)
            ->assertSee('playsinline', false)
            ->assertSee('preload="metadata"', false)
            ->assertSee('data-es-promotion-sound', false)
            ->assertSeeText('Aktifkan suara')
            ->assertDontSee('autoplay', false)
            ->assertSee(route('partner-applications.create'), false)
            ->assertDontSee('Portal Resmi')
            ->assertDontSee('/mahasiswa')
            ->assertDontSee('KampusData')
            ->assertDontSee(route('register'));
    }

    public function test_bino_shortcut_and_travel_tips_use_the_original_local_image(): void
    {
        $destination = Destination::factory()->create(['status' => 'published', 'published_at' => now()]);
        $home = $this->get(route('home'))->assertOk();
        $detail = $this->get(route('wisata.show', $destination->slug))->assertOk();
        $homeDocument = HTMLDocument::createFromString($home->getContent(), LIBXML_NOERROR);
        $detailDocument = HTMLDocument::createFromString($detail->getContent(), LIBXML_NOERROR);

        $shortcut = $homeDocument->querySelector('.es-home-bino[aria-label="Buka Bino AI"][title="Buka Bino AI"]');
        $this->assertNotNull($shortcut);
        $this->assertSame(route('bino-ai.index'), $shortcut->getAttribute('href'));

        $homeAction = $homeDocument->querySelector('.es-home-hero a .es-bino-mark');
        foreach ([$shortcut->querySelector('img'), $homeAction, $detailDocument->querySelector('.es-detail__guide-avatar img')] as $image) {
            $this->assertNotNull($image);
            $this->assertSame(asset('images/bino-ai/bino-ai.png'), $image->getAttribute('src'));
            $this->assertGreaterThan(0, (int) $image->getAttribute('width'));
            $this->assertGreaterThan(0, (int) $image->getAttribute('height'));
        }

        $this->assertSame(IMAGETYPE_PNG, getimagesize(public_path('images/bino-ai/bino-ai.png'))[2]);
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
            ->assertSeeText('Belum ada rating')
            ->assertDontSee('120+ ulasan')
            ->assertDontSee('Terverifikasi');

        $cards = $response->viewData('cards');
        $this->assertSame(['destination', 'umkm'], $cards->pluck('objectType')->all());
        $this->assertSame([$tourism->id, $business->id], $cards->pluck('objectId')->all());
    }

    public function test_partner_cta_uses_availability_and_only_links_to_partner_registration(): void
    {
        config([
            'partner-registration.enabled' => false,
            'partner-registration.terms_version' => 'test-v2',
            'partner-registration.terms_url' => 'https://example.test/terms',
            'partner-registration.category_slugs.umkm' => ['kuliner'],
        ]);

        $route = route('partner-applications.create');
        $href = 'href="'.$route.'"';
        Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $closed = $this->get(route('home'))->assertOk()->assertSee($href, false);
        $document = HTMLDocument::createFromString($closed->getContent(), LIBXML_NOERROR);
        $this->assertNull($document->querySelector('.es-public-partner-register'));
        $this->assertSame($route, $document->querySelector('.es-home-how__card--partner a')->getAttribute('href'));
        $this->assertSame($route, $document->querySelector('.es-home-partner a.es-button')->getAttribute('href'));

        config(['partner-registration.enabled' => true, 'partner-registration.category_slugs.umkm' => ['tidak-ada']]);
        $this->get(route('home'))->assertOk()->assertSee($href, false);
        config(['partner-registration.category_slugs.umkm' => ['kuliner']]);
        $available = $this->get(route('home'))->assertOk()
            ->assertSee($href, false)
            ->assertDontSee('href="'.route('register').'"', false);
        $document = HTMLDocument::createFromString($available->getContent(), LIBXML_NOERROR);
        $this->assertNull($document->querySelector('.es-public-partner-register'));
        $this->assertSame($route, $document->querySelector('.es-home-how__card--partner a')->getAttribute('href'));
        $this->assertSame($route, $document->querySelector('.es-home-partner a.es-button')->getAttribute('href'));

        config(['partner-registration.terms_url' => 'http://example.test/terms']);
        $this->get(route('home'))->assertOk()->assertSee($href, false);
        config(['partner-registration.terms_url' => 'https://example.test/terms']);
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()
            ->assertSee($href, false)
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

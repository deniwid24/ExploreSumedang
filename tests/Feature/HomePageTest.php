<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_public_home_renders_the_figma_sections_in_order(): void
    {
        $response = $this->get(route('home'))->assertOk()->assertViewIs('home')
            ->assertSeeInOrder([
                'Jelajahi Pesona Sumedang',
                'Kategori Cepat',
                'UMKM Naik Kelas',
                'Rekomendasi & Terfavorit',
                'Tahukah Anda?',
                'Navigasi Beranda',
            ])
            ->assertSee('Belum ada rekomendasi yang dipublikasikan.')
            ->assertDontSee('Navigasi utama')
            ->assertDontSee('/mahasiswa')
            ->assertDontSee('KampusData');

        if (Route::has('login') && Route::has('register')) {
            $response->assertSee(route('login'))->assertSee(route('register'));
        } else {
            $this->assertMatchesRegularExpression('/class="home-account"\s+aria-disabled="true"/', $response->getContent());
            $this->assertMatchesRegularExpression('/class="home-register"\s+aria-disabled="true"/', $response->getContent());
        }
    }

    public function test_home_places_public_records_in_reference_order_without_inventing_review_data(): void
    {
        $culinary = Category::factory()->umkm()->create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        $tourism = Destination::factory()->create([
            'name' => 'Nabawadatala', 'district' => 'Citengah', 'status' => 'published', 'published_at' => now(),
        ]);
        $business = Umkm::factory()->for($culinary)->create([
            'name' => 'PNSEAFOOD', 'district' => 'Tanjungsari', 'status' => 'published', 'published_at' => now(),
        ]);
        Umkm::factory()->for($culinary)->create(['name' => 'Kopi Geulis']);
        Umkm::factory()->for($culinary)->create([
            'name' => 'Anyaman Cikeruh', 'district' => 'Lokasi berbeda', 'status' => 'published', 'published_at' => now(),
        ]);

        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder([$business->name, $tourism->name])
            ->assertSee(route('umkm.index', ['category' => $culinary->slug]))
            ->assertSee(route('umkm.show', $business->slug))
            ->assertSee(route('wisata.show', $tourism->slug))
            ->assertSee('images/home/pnseafood.webp')
            ->assertSee('images/home/nabawadatala.webp')
            ->assertSee('Anyaman Cikeruh')
            ->assertDontSee('images/home/anyaman-cikeruh.webp')
            ->assertDontSee('Kopi Geulis')
            ->assertDontSee('120+ ulasan')
            ->assertDontSee('Terverifikasi');
    }

    public function test_catalogs_keep_the_public_shell_and_home_css_is_only_loaded_on_home(): void
    {
        $this->get(route('wisata.index'))->assertOk()
            ->assertSee('Navigasi utama')->assertDontSee('explore-home');
        $this->get(route('umkm.index'))->assertOk()
            ->assertSee('Navigasi utama')->assertDontSee('explore-home');
    }

    public function test_desktop_navigation_links_and_current_page_follow_the_public_route(): void
    {
        $expectedLinks = [
            'Beranda' => route('home'),
            'Kategori' => route('kategori.index'),
            'Wisata' => route('wisata.index'),
            'UMKM' => route('umkm.index'),
            'Bino AI' => route('bino-ai.index'),
            'Tentang' => route('about.index'),
        ];

        $activeLinksByRoute = [
            'home' => 'Beranda',
            'kategori.index' => 'Kategori',
            'wisata.index' => 'Wisata',
            'umkm.index' => 'UMKM',
            'bino-ai.index' => 'Bino AI',
            'about.index' => 'Tentang',
        ];

        foreach ($activeLinksByRoute as $route => $current) {
            $response = $this->get(route($route))->assertOk();
            $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
            $navigation = $document->querySelector('[data-desktop-navigation]');
            $this->assertNotNull($navigation, $route);

            $links = [];
            foreach ($navigation->querySelectorAll('a') as $link) {
                $links[trim($link->textContent)] = $link->getAttribute('href');
            }

            $activeLinks = $navigation->querySelectorAll('[aria-current]');
            $this->assertSame($expectedLinks, $links, $route);
            $this->assertCount(1, $activeLinks, $route);
            $this->assertSame($current, $activeLinks->item(0)?->textContent, $route);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class BinoAiPageTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_development_environments_render_the_real_welcome_instead_of_a_sample_conversation(string $environment): void
    {
        $this->app->instance('env', $environment);
        config(['bino.enabled' => false, 'bino.api_key' => '']);
        Http::preventStrayRequests();

        $this->get(route('bino-ai.index', ['preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('bino-ai.index')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeText('Halo! Saya Bino AI')
            ->assertSeeText('Gemini belum aktif')
            ->assertSeeText('Jelajahi pilihan lokal')
            ->assertSee('data-bino-prompt="Rekomendasi wisata di Sumedang."', false)
            ->assertSee('data-bino-prompt="Rekomendasikan tempat kuliner di Sumedang berdasarkan katalog"', false)
            ->assertSee('data-bino-prompt="Rekomendasi oleh-oleh"', false)
            ->assertSee('data-bino-prompt="Rekomendasi kerajinan"', false)
            ->assertDontSeeText('Contoh percakapan')
            ->assertDontSeeText('Aktif')
            ->assertDontSeeText('640 ulasan')
            ->assertDontSeeText('15.000')
            ->assertDontSeeText('Dinas Pariwisata Sumedang')
            ->assertDontSeeText('Hotel Keluarga')
            ->assertDontSeeText('Penginapan');
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_environments_omit_the_fictional_conversation_and_claims(string $environment): void
    {
        $this->app->instance('env', $environment);
        config([
            'bino.enabled' => false,
            'bino.local_preview' => false,
        ]);
        Http::preventStrayRequests();

        $this->get(route('bino-ai.index', ['preview' => 'figma']))
            ->assertOk()
            ->assertSeeText('Bino AI')
            ->assertSeeText('Gemini belum aktif.')
            ->assertSeeText('Halo! Saya Bino AI')
            ->assertSeeText('Oleh-Oleh')
            ->assertSeeText('Kerajinan')
            ->assertSeeText('Foto belum tersedia')
            ->assertDontSeeText('Contoh percakapan')
            ->assertDontSeeText('Aktif')
            ->assertDontSeeText('Sampurasun')
            ->assertDontSeeText('Kampung Ladang & River Citengah')
            ->assertDontSeeText('Saung Tahu Renyah Citengah')
            ->assertDontSeeText('640 ulasan')
            ->assertDontSeeText('15.000')
            ->assertDontSeeText('Rekomendasi Terverifikasi')
            ->assertDontSeeText('Dinas Pariwisata Sumedang')
            ->assertDontSeeText('Hotel Keluarga')
            ->assertDontSeeText('Penginapan');
    }

    public function test_production_cards_use_only_published_records_from_all_four_catalogs(): void
    {
        $this->app->instance('env', 'production');
        $this->freezeTime();
        Http::preventStrayRequests();

        $published = ['status' => 'published', 'published_at' => now()->subMinute()];
        $destination = Destination::factory()->create($published + ['name' => 'Destinasi Katalog', 'ticket_price' => 15000]);
        $culinaryCategory = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $culinary = Umkm::factory()->for($culinaryCategory)->create($published + ['name' => 'Kuliner Katalog']);
        $souvenirCategory = Category::factory()->umkm()->create(['slug' => 'oleh-oleh']);
        $souvenir = Umkm::factory()->for($souvenirCategory)->create($published + ['name' => 'Oleh-Oleh Katalog']);
        $craftCategory = Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $craft = Umkm::factory()->for($craftCategory)->create($published + ['name' => 'Kerajinan Katalog']);
        Umkm::factory()->create(['name' => 'Usaha Kategori Lain', 'status' => 'published', 'published_at' => now()]);
        Umkm::factory()->for($culinaryCategory)->create(['name' => 'Kuliner Draf']);
        Umkm::factory()->for($culinaryCategory)->create($published + ['name' => 'Kuliner Demo', 'slug' => 'demo-umkm-kuliner']);

        $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertSeeText($destination->name)
            ->assertSeeText($culinary->name)
            ->assertSeeText($souvenir->name)
            ->assertSeeText($craft->name)
            ->assertSee('href="'.route('wisata.index').'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'kuliner']).'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'oleh-oleh']).'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'kerajinan']).'"', false)
            ->assertDontSeeText('Usaha Kategori Lain')
            ->assertDontSeeText('Kuliner Draf')
            ->assertDontSeeText('Kuliner Demo');
    }

    public function test_bino_ai_is_the_current_page_and_links_to_home_and_categories(): void
    {
        $response = $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('wisata.index').'"', false)
            ->assertSee('href="'.route('kategori.index').'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'kuliner']).'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'oleh-oleh']).'"', false)
            ->assertSee('href="'.route('umkm.index', ['category' => 'kerajinan']).'"', false);

        $href = preg_quote(route('bino-ai.index'), '~');

        $this->assertMatchesRegularExpression('~href="'.$href.'"\s+aria-current="page"~', $response->getContent());
    }

    #[TestWith([4.9, '4.9'])]
    #[TestWith([9, 'Rating belum tersedia'])]
    public function test_recommendation_renders_supplied_catalog_fields_with_a_valid_rating_or_fallback(int|float $rating, string $expectedRating): void
    {
        $card = [
            'title' => 'Dapur Ilustrasi',
            'category' => 'Kuliner',
            'location' => 'Sumedang Selatan',
            'summary' => 'Hidangan hangat untuk dinikmati bersama keluarga.',
            'price' => 'Rp 25.000',
            'priceUnit' => 'porsi',
            'rating' => $rating,
            'image' => ['url' => asset('images/bino-ai/bino-ai.png'), 'alt' => 'Bino AI'],
            'detailUrl' => route('umkm.show', 'dapur-ilustrasi'),
        ];

        $this->blade('<x-explore.bino-recommendation :card="$card" culinary />', ['card' => $card])
            ->assertSee($expectedRating)
            ->assertSee('Dapur Ilustrasi')
            ->assertSee('Sumedang Selatan')
            ->assertSee('Hidangan hangat untuk dinikmati bersama keluarga.')
            ->assertSee('Rp 25.000')
            ->assertSee('/ porsi')
            ->assertSee('alt="Bino AI"', false)
            ->assertSee('href="'.$card['detailUrl'].'"', false)
            ->assertSee('disabled aria-label="Lihat Menu, belum tersedia"', false);
    }

    public function test_composer_has_a_clear_text_input_without_unavailable_media_controls(): void
    {
        $response = $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertSee('action="'.route('bino-ai.ask').'"', false)
            ->assertSee('type="submit" aria-label="Kirim pesan"', false)
            ->assertDontSeeText('Contoh percakapan')
            ->assertSee('for="bino-message"', false)
            ->assertSee('maxlength="500"', false)
            ->assertSee('placeholder="Tanyakan wisata, kuliner, atau UMKM Sumedang..."', false)
            ->assertDontSee('aria-label="Tambah gambar"', false)
            ->assertDontSee('aria-label="Mikrofon"', false);
    }

    public function test_bino_ai_page_rejects_post_requests(): void
    {
        $this->post(route('bino-ai.index'), ['message' => 'Halo'])
            ->assertMethodNotAllowed();
    }
}

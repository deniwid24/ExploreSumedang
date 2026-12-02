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
    public function test_development_environments_render_a_labeled_private_example(string $environment): void
    {
        $this->app->instance('env', $environment);
        Http::preventStrayRequests();

        $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertViewIs('bino-ai.index')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeTextInOrder([
                'Layanan percakapan Bino AI belum tersedia.',
                'Contoh percakapan',
                'Sampurasun',
                'tempat sejuk',
                'Jelajahi wisata',
                'Jelajahi kategori',
            ])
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
        Http::preventStrayRequests();

        $this->get(route('bino-ai.index', ['preview' => 'figma']))
            ->assertOk()
            ->assertSeeText('Bino AI')
            ->assertSeeText('Layanan percakapan Bino AI belum tersedia.')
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

    public function test_production_cards_use_only_published_wisata_and_culinary_records(): void
    {
        $this->app->instance('env', 'production');
        $this->freezeTime();
        Http::preventStrayRequests();

        $published = ['status' => 'published', 'published_at' => now()->subMinute()];
        $destination = Destination::factory()->create($published + ['name' => 'Destinasi Katalog', 'ticket_price' => 15000]);
        $culinaryCategory = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $culinary = Umkm::factory()->for($culinaryCategory)->create($published + ['name' => 'Kuliner Katalog']);
        Umkm::factory()->create(['name' => 'Usaha Kategori Lain', 'status' => 'published', 'published_at' => now()]);
        Umkm::factory()->for($culinaryCategory)->create(['name' => 'Kuliner Draf']);
        Umkm::factory()->for($culinaryCategory)->create($published + ['name' => 'Kuliner Demo', 'slug' => 'demo-umkm-kuliner']);

        $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertSeeText($destination->name)
            ->assertSeeText($culinary->name)
            ->assertSeeText('Rp 15.000')
            ->assertSee('href="'.route('wisata.show', $destination->slug).'"', false)
            ->assertSee('href="'.route('umkm.show', $culinary->slug).'"', false)
            ->assertSeeText('Rating belum tersedia')
            ->assertSeeText('Menu belum tersedia.')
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
            ->assertSee('href="'.route('kategori.index', ['q' => 'tahu']).'"', false);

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
            'image' => ['url' => asset('images/bino-ai/mascot.webp'), 'alt' => 'Ilustrasi fixture tes'],
            'detailUrl' => route('umkm.show', 'dapur-ilustrasi'),
        ];

        $this->blade('<x-explore.bino-recommendation :card="$card" culinary />', ['card' => $card])
            ->assertSee($expectedRating)
            ->assertSee('Dapur Ilustrasi')
            ->assertSee('Sumedang Selatan')
            ->assertSee('Hidangan hangat untuk dinikmati bersama keluarga.')
            ->assertSee('Rp 25.000')
            ->assertSee('/ porsi')
            ->assertSee('alt="Ilustrasi fixture tes"', false)
            ->assertSee('href="'.$card['detailUrl'].'"', false)
            ->assertSee('disabled aria-label="Lihat Menu, belum tersedia"', false);
    }

    public function test_composer_controls_are_disabled_and_render_without_a_submit_form(): void
    {
        $response = $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertDontSee('<form', false);

        foreach (['Reset percakapan', 'Tambah gambar', 'Mikrofon', 'Kirim pesan'] as $label) {
            $this->assertMatchesRegularExpression(
                '~<button\b(?=[^>]*\sdisabled(?:\s|>))(?=[^>]*\baria-label="'.preg_quote($label, '~').'")[^>]*>~',
                $response->getContent(),
            );
        }

        $this->assertMatchesRegularExpression('~<textarea\b[^>]*\sdisabled(?:\s|>)~', $response->getContent());
        $response->assertSee('for="bino-message"', false)->assertDontSee('type="submit"', false);
    }

    public function test_bino_ai_page_rejects_post_requests(): void
    {
        $this->post(route('bino-ai.index'), ['message' => 'Halo'])
            ->assertMethodNotAllowed();
    }
}

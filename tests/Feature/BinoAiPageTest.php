<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BinoAiPageTest extends TestCase
{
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

    public function test_bino_ai_is_the_current_page_and_links_to_home_and_categories(): void
    {
        $response = $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('wisata.index').'"', false)
            ->assertSee('href="'.route('kategori.index').'"', false);

        $href = preg_quote(route('bino-ai.index'), '~');

        $this->assertMatchesRegularExpression('~href="'.$href.'"\s+aria-current="page"~', $response->getContent());
    }

    public function test_composer_controls_are_disabled_and_render_without_a_submit_form(): void
    {
        $response = $this->get(route('bino-ai.index'))
            ->assertOk()
            ->assertDontSee('<form', false);

        foreach (['Tambah gambar', 'Mikrofon', 'Kirim pesan'] as $label) {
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

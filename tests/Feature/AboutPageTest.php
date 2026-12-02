<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    public function test_guest_can_open_about_without_a_database_and_navigate_with_plain_links(): void
    {
        config(['database.default' => 'unavailable', 'database.connections' => [], 'partner-registration.enabled' => false]);

        $response = $this->get(route('about.index'))
            ->assertOk()
            ->assertViewIs('about.index')
            ->assertSeeInOrder([
                'Tentang Platform',
                'Visi Utama',
                'Misi Strategis',
                'Dipandu Bino AI',
                'Kenali Bino AI',
                'Hubungi & Pengaduan Kami',
                'Surat elektronik',
                'Instagram',
                'WhatsApp',
                'Alamat pengelola',
                'Dukungan & kemitraan',
                'Informasi kemitraan belum tersedia.',
            ])
            ->assertSeeText('Proyek independen kelompok mahasiswa')
            ->assertDontSeeText('Didukung Oleh')
            ->assertDontSee('mailto:', false);

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $current = $document->querySelectorAll('nav[aria-label="Navigasi utama"] [aria-current="page"]');
        $this->assertCount(1, $current);
        $this->assertSame('Tentang Kami & Layanan', trim($current->item(0)->textContent));
        $this->assertSame(route('about.index'), $current->item(0)->getAttribute('href'));

        $services = $document->querySelector('.es-about__profile');
        $this->assertCount(2, $services->querySelectorAll('a'));
        $this->assertSame(route('wisata.index'), $services->querySelectorAll('a')->item(0)->getAttribute('href'));
        $this->assertSame(route('kategori.index'), $services->querySelectorAll('a')->item(1)->getAttribute('href'));
        $this->assertSame(route('bino-ai.index'), $document->querySelector('.es-about__bino a')->getAttribute('href'));
        $this->assertNotNull($document->querySelector('footer#tentang'));
        $this->assertCount(4, $document->querySelectorAll('.es-about__contacts dd'));
        foreach ($document->querySelectorAll('.es-about__contacts dd') as $contact) {
            $this->assertSame('Belum tersedia', $contact->textContent);
        }
        $this->assertCount(0, $document->querySelectorAll('.es-about__contacts a'));
    }

    #[DataProvider('previewEnvironments')]
    public function test_only_development_can_view_the_private_complaint_preview_without_unapproved_claims(string $environment, bool $showsPreview): void
    {
        $this->app->instance('env', $environment);

        $response = $this->get(route('about.index', ['preview' => 'figma']))->assertOk();

        foreach ([
            '24/7',
            'Disparbudpora',
            'Dekranasda',
            'UMKM Juara',
            'Pesona Indonesia',
            'Portal Resmi',
            'Penginapan',
        ] as $example) {
            $response->assertDontSee($example);
        }

        $response->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');

        if ($showsPreview) {
            $response->assertSeeText('Pratinjau formulir pengaduan');
        } else {
            $response->assertDontSeeText('Pratinjau formulir pengaduan')->assertDontSee('about-preview-message');
        }
    }

    /** @return array<string, array{string, bool}> */
    public static function previewEnvironments(): array
    {
        return [
            'local' => ['local', true],
            'testing' => ['testing', true],
            'staging' => ['staging', false],
            'production' => ['production', false],
        ];
    }

    public function test_complaint_controls_cannot_submit_or_accept_input(): void
    {
        $response = $this->get(route('about.index'))
            ->assertOk()
            ->assertSeeText('Fitur pengaduan belum tersedia.')
            ->assertDontSee('<form', false)
            ->assertDontSee('about-preview-message');

        $preview = $this->get(route('about.index', ['preview' => 'figma']))->assertOk()->assertDontSee('<form', false);
        $document = HTMLDocument::createFromString($preview->getContent(), LIBXML_NOERROR);
        $this->assertCount(2, $document->querySelectorAll('.es-about__complaint fieldset[disabled] input'));
        $this->assertCount(1, $document->querySelectorAll('.es-about__complaint fieldset[disabled] textarea'));
        $this->assertCount(1, $document->querySelectorAll('.es-about__complaint-button[type="button"][disabled]'));

        $this->post(route('about.index'), ['message' => 'Test'])->assertMethodNotAllowed();
    }

    public function test_home_keeps_one_legacy_about_anchor(): void
    {
        $this->mock(HomeController::class, function ($mock): void {
            $mock->shouldReceive('__invoke')->once()->andReturnUsing(fn () => view('home', [
                'cards' => collect(),
                'catalogCategories' => [],
                'registrationAvailable' => false,
            ]));
        });

        $response = $this->get(route('home'))->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertCount(1, $document->querySelectorAll('[id="tentang"]'));
        $this->assertNotNull($document->querySelector('#tentang a[href="'.route('about.index').'"]'));
    }
}

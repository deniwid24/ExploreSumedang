<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use Dom\HTMLDocument;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_guest_can_open_about_with_unconfigured_contacts_and_navigate_with_plain_links(): void
    {
        $this->setUpUsesIsolatedDatabase();
        config(['partner-registration.enabled' => false]);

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
                'Informasi dukungan dan kemitraan resmi sedang disiapkan.',
            ])
            ->assertSeeText('Proyek independen kelompok mahasiswa')
            ->assertDontSeeText('Didukung Oleh')
            ->assertDontSeeText('Belum tersedia')
            ->assertDontSee('mailto:', false);

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $current = $document->querySelectorAll('nav[aria-label="Navigasi utama"] [aria-current="page"]');
        $this->assertCount(1, $current);
        $this->assertSame('Tentang Kami', trim($current->item(0)->textContent));
        $this->assertSame(route('about.index'), $current->item(0)->getAttribute('href'));

        $services = $document->querySelector('.es-about__profile');
        $this->assertCount(2, $services->querySelectorAll('a'));
        $this->assertSame(route('wisata.index'), $services->querySelectorAll('a')->item(0)->getAttribute('href'));
        $this->assertSame(route('kategori.index'), $services->querySelectorAll('a')->item(1)->getAttribute('href'));
        $this->assertSame(route('bino-ai.index'), $document->querySelector('.es-about__bino a')->getAttribute('href'));
        $this->assertNotNull($document->querySelector('footer#tentang'));
        $this->assertCount(4, $document->querySelectorAll('.es-about__contacts dd'));
        foreach ($document->querySelectorAll('.es-about__contacts dd') as $contact) {
            $this->assertSame('Informasi sedang disiapkan', trim($contact->textContent));
        }
        $this->assertCount(0, $document->querySelectorAll('.es-about__contacts a'));
    }

    public function test_complaint_form_is_available_with_all_categories_and_required_fields(): void
    {
        $this->setUpUsesIsolatedDatabase();
        $response = $this->get(route('about.index'))
            ->assertOk()
            ->assertSee(route('about.complaints.store'), false)
            ->assertSeeText('Kirim Pengaduan');

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $form = $document->querySelector('details.es-about__complaint form');
        $this->assertNotNull($form);
        $this->assertSame('post', $form->getAttribute('method'));
        $this->assertNotNull($form->querySelector('input[name="_token"]'));
        $this->assertCount(5, $form->querySelectorAll('[required]'));
        $this->assertCount(7, $form->querySelectorAll('select[name="category"] option:not([value=""])'));
        $this->assertNotNull($form->querySelector('button[type="reset"][data-about-complaint-cancel]'));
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

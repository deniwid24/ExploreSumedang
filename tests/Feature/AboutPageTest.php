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
        config(['database.default' => 'unavailable', 'database.connections' => []]);

        $response = $this->get(route('about.index'))
            ->assertOk()
            ->assertViewIs('about.index')
            ->assertSeeInOrder([
                'Mengenal Platform',
                'Visi',
                'Misi',
                'Kenali Bino AI',
                'Kontak Kami',
                'Formulir Pesan Pengaduan',
                'Layanan Kami',
            ])
            ->assertDontSeeText('Didukung Oleh')
            ->assertDontSee('mailto:', false);

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertCount(3, $document->querySelectorAll('nav'));
        foreach ($document->querySelectorAll('nav') as $navigation) {
            $current = $navigation->querySelectorAll('[aria-current]');
            $this->assertCount(1, $current);
            $this->assertSame('Tentang', trim($current->item(0)->textContent));
            $this->assertSame('page', $current->item(0)->getAttribute('aria-current'));
            $this->assertSame(route('about.index'), $current->item(0)->getAttribute('href'));
        }

        $services = $document->querySelector('.about-services');
        $this->assertCount(2, $services->querySelectorAll('a'));
        $this->assertSame(route('kategori.index'), $services->querySelectorAll('a')->item(0)->getAttribute('href'));
        $this->assertSame(route('bino-ai.index'), $services->querySelectorAll('a')->item(1)->getAttribute('href'));
        $this->assertCount(3, $services->querySelectorAll('[aria-disabled="true"]'));
    }

    #[DataProvider('previewEnvironments')]
    public function test_figma_contact_examples_and_support_badges_are_local_preview_only(string $environment, bool $showsExamples): void
    {
        $this->app->instance('env', $environment);

        $response = $this->get(route('about.index', ['preview' => 'figma']))->assertOk();

        $response->assertSeeText('Belum tersedia')->assertDontSee('mailto:', false)->assertDontSee('tel:', false);

        if ($showsExamples) {
            $response->assertSeeText('Contoh Figma')->assertSeeText('Contoh Lencana');
            $this->assertTrue($response->headers->hasCacheControlDirective('private'));
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        } else {
            $response->assertDontSeeText('Contoh Lencana');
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
            ->assertDontSee('<form', false);

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertCount(6, $document->querySelectorAll('.about-complaint fieldset[disabled] input'));
        $this->assertCount(1, $document->querySelectorAll('.about-complaint fieldset[disabled] textarea'));
        $this->assertCount(1, $document->querySelectorAll('.about-complaint button[type="button"][disabled]'));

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

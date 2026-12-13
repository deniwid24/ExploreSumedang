<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class ExploreV2LayoutTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_public_layout_shows_partner_registration_link_or_availability_disclosure(): void
    {
        config(['partner-registration.enabled' => false]);
        $category = Category::factory()->destination()->create(['slug' => 'wisata-alam']);
        $destination = Destination::factory()->for($category)->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $details = route('wisata.show', $destination->slug);
        $registration = route('partner-applications.create');

        $response = $this->get($details)->assertOk()->assertDontSee($registration);
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertNotNull($document->querySelector('body.es-v2--public'));
        $this->assertNotNull($document->querySelector('a.es-skip[href="#konten"]'));
        $this->assertNotNull($document->querySelector('button[aria-controls="es-main-drawer"][aria-expanded="false"]'));
        $drawer = $document->querySelector('dialog#es-main-drawer[aria-labelledby]');
        $this->assertNotNull($drawer);
        $this->assertSame('Menu Navigasi', trim($drawer->querySelector('h2')->textContent));
        $this->assertSame(route('home'), $drawer->querySelector('.es-brand')->getAttribute('href'));
        $this->assertSame(route('login'), $document->querySelector('.es-public-login')->getAttribute('href'));
        $menu = $document->querySelector('nav[aria-label="Navigasi utama"] > ul');
        $entry = $menu->querySelector('li:last-child details:not([open])');
        $this->assertSame('Daftar Mitra', trim($entry->querySelector('summary')->textContent));
        $this->assertSame('Tentang Kami & Layanan', trim($menu->querySelector('li:nth-last-child(2) a')->textContent));
        $this->assertNotNull($entry->querySelector('summary[aria-describedby="nav-partner-status"] .es-figma-icon--partner'));
        $this->assertSame('Pendaftaran mitra belum dibuka.', $entry->querySelector('#nav-partner-status')->textContent);
        $this->assertNull($document->querySelector('.es-public-header a[href*="penginapan"]'));

        config([
            'partner-registration.enabled' => true,
            'partner-registration.terms_version' => 'test-1',
            'partner-registration.terms_url' => 'https://example.com/syarat',
            'partner-registration.category_slugs.destination' => [$category->slug],
        ]);

        $available = $this->get($details)->assertOk()->assertSee($registration);
        $document = HTMLDocument::createFromString($available->getContent(), LIBXML_NOERROR);
        $link = $document->querySelector('nav[aria-label="Navigasi utama"] > ul > li:last-child a.es-partner-registration__trigger');
        $this->assertSame($registration, $link->getAttribute('href'));
        $this->assertNotNull($link->querySelector('.es-figma-icon--partner'));
        $this->assertNull($document->getElementById('nav-partner-status'));
        $this->actingAs(User::factory()->create())->get($details)
            ->assertOk()
            ->assertDontSee($registration)
            ->assertSee('href="'.route('account').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
    }

    #[TestWith(['home', 'Beranda'])]
    #[TestWith(['kategori.index', 'Kategori'])]
    #[TestWith(['bino-ai.index', 'Bino AI'])]
    #[TestWith(['about.index', 'Tentang Kami & Layanan'])]
    #[TestWith(['wisata.index', null])]
    public function test_public_pages_share_a_single_menu_with_the_current_link_and_catalog_fallback(string $page, ?string $label): void
    {
        Category::factory()->umkm()->create(['slug' => 'kuliner']);

        $response = $this->get(route($page))->assertOk();

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertCount(1, $document->querySelectorAll('button[aria-controls="es-main-drawer"][hidden]'));
        $this->assertCount(1, $document->querySelectorAll('nav[aria-label="Navigasi utama"]'));
        $this->assertCount(1, $document->querySelectorAll('dialog.es-public-drawer:not([open])'));
        $header = $document->querySelector('.es-public-header__dock');
        $this->assertNotNull($header->querySelector('details.es-submenu a[href="'.route('wisata.index').'"]'));
        $this->assertNotNull($header->querySelector('details.es-submenu a[href="'.route('umkm.index', ['category' => 'kuliner']).'"]'));
        $this->assertSame('Masuk Akun', $header->querySelector('.es-public-login__drawer-label')->textContent);
        $active = $header->querySelector('nav > ul > li > a[aria-current="page"]');
        $this->assertSame($label, $active === null ? null : trim($active->textContent));
    }

    public function test_login_uses_the_auth_layout_and_preserves_its_form_contract(): void
    {
        $response = $this->get(route('login'))->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $form = $document->querySelector('body.es-v2--auth form');

        $this->assertNotNull($form);
        $this->assertSame('POST', $form->getAttribute('method'));
        $this->assertSame(route('login.store'), $form->getAttribute('action'));
        $this->assertNotNull($form->querySelector('input[name="_token"]'));
        $this->assertNotNull($form->querySelector('input[name="remember"][type="checkbox"]:not([checked])'));
        $this->assertNotNull($form->querySelector('input#password[type="password"][autocomplete="current-password"]:not([value])'));
        $this->assertNotNull($form->querySelector('button[type="button"][aria-controls="password"][aria-pressed="false"][hidden]'));
    }

    #[TestWith(['admin'])]
    #[TestWith(['mitra'])]
    public function test_workspace_renders_navigation_once_with_only_existing_destinations(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $response = $this->actingAs($user)->get(route($role.'.dashboard'))->assertOk();

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertNotNull($document->querySelector('body.es-v2--'.$role));
        $identity = $role === 'admin' ? '.es-admin-identity strong' : '.es-workspace__identity';
        $this->assertSame($user->name, $document->querySelector($identity)->textContent);
        $links = $document->querySelectorAll('.es-workspace__navigation a');
        $this->assertCount($role === 'admin' ? 13 : 5, $links);
        $this->assertSame(route($role.'.dashboard'), $links->item(0)->getAttribute('href'));
        $this->assertSame('page', $links->item(0)->getAttribute('aria-current'));
        if ($role === 'admin') {
            $categoryLinks = $document->querySelectorAll('.es-admin-nav details li a');
            $this->assertCount(4, $categoryLinks);
            $this->assertSame('Oleh-Oleh', $categoryLinks->item(2)->textContent);
            $this->assertSame(route('admin.umkms.index', ['category' => 'oleh-oleh']), $categoryLinks->item(2)->getAttribute('href'));
            $this->assertSame('Semua UMKM', trim($document->querySelector('.es-admin-nav > a[href="'.route('admin.umkms.index').'"]')->textContent));
            $this->assertSame('Review Foto Katalog', trim($document->querySelector('.es-admin-nav > a[href="'.route('admin.catalog-photo-reviews.index').'"]')->textContent));
        }
        $logout = $document->querySelector('.es-workspace__menu form');
        $this->assertSame('POST', $logout->getAttribute('method'));
        $this->assertSame(route('logout'), $logout->getAttribute('action'));
        $this->assertNotNull($logout->querySelector('input[name="_token"]'));
    }

    public function test_field_components_preserve_semantics_and_escape_values(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['note' => ['Catatan tidak valid.']])));

        $html = Blade::render(<<<'BLADE'
            <x-explore.auth-field name="group" id="group-id" label="Kategori" control="select"
                :options="['wisata' => 'Wisata']" value="wisata" disabled required />
            <x-explore.auth-field name="note" id="note-id" label="Catatan" control="textarea"
                hint="Tulis catatan singkat." :value="$note" aria-describedby="extra" />
            <x-explore.status-badge tone="warning">Menunggu</x-explore.status-badge>
            <x-explore.table-region label="Data usaha"><table><tr><th>Usaha</th></tr></table></x-explore.table-region>
            BLADE, ['note' => 'Nama <lokal>'], deleteCachedView: true);
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        $this->assertNotNull($document->querySelector('label[for="group-id"]'));
        $this->assertNotNull($document->querySelector('select#group-id[name="group"][disabled][required] option[selected]'));
        $note = $document->querySelector('textarea#note-id');
        $this->assertSame('Nama <lokal>', $note->textContent);
        $this->assertSame('true', $note->getAttribute('aria-invalid'));
        $this->assertSame('extra note-id-hint note-id-error', $note->getAttribute('aria-describedby'));
        $this->assertSame('Catatan tidak valid.', $document->querySelector('#note-id-error')->textContent);
        $this->assertNotNull($document->querySelector('.es-badge.es-tone--warning'));
        $this->assertNotNull($document->querySelector('[role="region"][tabindex="0"][aria-label="Data usaha"] table'));
    }
}

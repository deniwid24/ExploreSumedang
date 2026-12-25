<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Dom\HTMLDocument;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PartnerRegistrationViewTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'partner-registration.enabled' => true,
            'partner-registration.terms_version' => 'test-v2',
            'partner-registration.terms_url' => 'https://example.test/partner-terms',
            'partner-registration.category_slugs.umkm' => ['sample-umkm'],
        ]);
    }

    public function test_guest_form_exposes_labels_and_safe_password_and_consent_defaults(): void
    {
        Category::factory()->umkm()->create(['slug' => 'sample-umkm']);

        $response = $this->get(route('partner-applications.create'))->assertOk()
            ->assertSeeText('Daftar Mitra')
            ->assertSeeText('Kembangkan potensi usaha Anda bersama Explore Sumedang.');

        $page = HTMLDocument::createFromString($response->getContent());
        $form = $page->querySelector('form');
        $this->assertSame('POST', $form->getAttribute('method'));
        $this->assertSame(route('partner-applications.store'), $form->getAttribute('action'));
        $this->assertNotEmpty($form->querySelector('input[name="_token"]')->getAttribute('value'));
        $this->assertSame('test-v2', $form->querySelector('input[name="terms_version"]')->getAttribute('value'));
        $this->assertSame(route('home'), $page->querySelector('a[aria-label="Kembali ke beranda"]')->getAttribute('href'));
        $this->assertNotNull($page->querySelector('a[href="'.route('login').'"]'));
        $this->assertNotNull($form->querySelector('section.es-auth-register__group[aria-labelledby="partner-owner-title"]'));
        $this->assertNotNull($form->querySelector('section.es-auth-register__group[aria-labelledby="partner-business-title"]'));
        $this->assertNotNull($form->querySelector('section.es-auth-register__group[aria-labelledby="partner-security-title"]'));

        foreach (['name', 'owner_whatsapp', 'email', 'business_name', 'category_id', 'business_address', 'password', 'password_confirmation'] as $field) {
            $this->assertNotEmpty(trim($form->querySelector('label[for="'.$field.'"]')->textContent));
            $this->assertNotNull($form->querySelector('#'.$field.'[name="'.$field.'"]'));
        }

        $this->assertNotNull($form->querySelector('input#name[autocomplete="name"]'));
        $this->assertNotNull($form->querySelector('input#email[autocomplete="email"]'));
        $this->assertNotNull($form->querySelector('input#owner_whatsapp[type="tel"][inputmode="tel"]'));
        $this->assertNotNull($form->querySelector('select#category_id[required]'));
        $this->assertCount(2, $form->querySelectorAll('input[type="password"][autocomplete="new-password"]:not([value])'));
        $this->assertNotNull($form->querySelector('button[type="button"][aria-controls="password_confirmation"][aria-label][aria-pressed="false"][hidden]'));
        $this->assertCount(2, $form->querySelectorAll('button[data-es-password-toggle] .es-password-toggle__eye'));
        $this->assertCount(2, $form->querySelectorAll('button[data-es-password-toggle] .es-password-toggle__eye-off'));
        $this->assertNotNull($form->querySelector('label > input[name="terms_accepted"][type="checkbox"][required]:not([checked])'));
        $this->assertNotNull($form->querySelector('a[href="https://example.test/partner-terms"][rel="noopener noreferrer"]'));
        $this->assertNotNull($page->querySelector('main a[href="'.route('legal.privacy').'"]'));
    }

    public function test_policy_drafts_are_public_when_registration_is_closed(): void
    {
        config(['partner-registration.enabled' => false]);

        $this->get(route('legal.partner-terms'))->assertOk()
            ->assertSeeText(['Syarat dan Ketentuan Mitra', 'Persyaratan pengajuan', 'Penangguhan akun mitra'])
            ->assertSeeHtml('href="'.route('legal.privacy').'"');
        $this->get(route('legal.privacy'))->assertOk()
            ->assertSeeText(['Kebijakan Privasi', 'Google Gemini', 'Retensi dan permintaan terkait data']);
    }

    public function test_validation_renders_field_errors_and_only_restores_safe_input(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'sample-umkm']);
        Category::factory()->umkm()->create(['name' => 'Kategori Tersembunyi']);
        $name = 'Pemilik <Usaha>';
        $payload = [
            'name' => $name,
            'email' => ' PEMILIK@EXAMPLE.TEST ',
            'owner_whatsapp' => 'Nomor Privat Keliru',
            'business_name' => 'Nama Usaha Privat',
            'category_id' => $category->id,
            'business_address' => 'Alamat Usaha Privat',
            'password' => 'kata sandi privat fixture',
            'password_confirmation' => 'konfirmasi privat yang berbeda',
            'terms_accepted' => '1',
            'terms_version' => 'test-v1',
        ];

        $this->post(route('partner-applications.store'), $payload)
            ->assertRedirectToRoute('partner-applications.create')
            ->assertSessionHasErrors(['owner_whatsapp', 'password', 'terms_version']);

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('partner-applications.create'))->assertOk()
            ->assertDontSeeText('Kategori Tersembunyi');
        $page = HTMLDocument::createFromString($response->getContent());

        $this->assertSame($name, $page->querySelector('#name')->getAttribute('value'));
        $this->assertSame('PEMILIK@EXAMPLE.TEST', $page->querySelector('#email')->getAttribute('value'));
        $this->assertSame((string) $category->id, $page->querySelector('#category_id option[selected]')->getAttribute('value'));
        $this->assertSame('test-v2', $page->querySelector('[name="terms_version"]')->getAttribute('value'));
        $this->assertNotNull($page->querySelector('[role="alert"]'));
        $this->assertNotNull($page->querySelector('#owner_whatsapp[aria-invalid="true"][aria-describedby="owner_whatsapp-error"]'));
        $this->assertStringContainsString('Masukkan nomor WhatsApp', $page->querySelector('#owner_whatsapp-error')->textContent);
        $this->assertNotNull($page->querySelector('#password[aria-invalid="true"][aria-describedby="password-error"]'));
        $this->assertSame('Konfirmasi kata sandi harus sama.', trim($page->querySelector('#password-error')->textContent));
        $this->assertNotNull($page->querySelector('[name="terms_accepted"][aria-invalid="true"][aria-describedby="partner-terms-errors"]:not([checked])'));
        $this->assertStringContainsString('Muat ulang formulir', $page->querySelector('#partner-terms-errors')->textContent);

        foreach (['owner_whatsapp', 'business_name', 'business_address', 'password', 'password_confirmation'] as $field) {
            $this->assertFalse($page->querySelector('#'.$field)->hasAttribute('value'));
            $response->assertDontSee($payload[$field]);
        }
    }

    public function test_category_and_address_errors_are_associated_with_their_controls(): void
    {
        Category::factory()->umkm()->create(['slug' => 'sample-umkm']);
        $unlisted = Category::factory()->umkm()->create(['name' => 'Kategori Tidak Diizinkan']);

        $this->post(route('partner-applications.store'), ['category_id' => $unlisted->id])
            ->assertSessionHasErrors(['category_id', 'business_address']);

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('partner-applications.create'))->assertOk()
            ->assertDontSeeText('Kategori Tidak Diizinkan');
        $page = HTMLDocument::createFromString($response->getContent());

        $this->assertNull($page->querySelector('#category_id option[selected]'));
        $categoryControl = $page->querySelector('select#category_id');
        $this->assertSame('true', $categoryControl->getAttribute('aria-invalid'));
        $this->assertSame('category_id-error', $categoryControl->getAttribute('aria-describedby'));
        $this->assertNotEmpty(trim($page->querySelector('#category_id-error')->textContent));
        $this->assertNotNull($page->querySelector('textarea#business_address[aria-invalid="true"][aria-describedby="business_address-error"]'));
        $this->assertNotEmpty(trim($page->querySelector('#business_address-error')->textContent));
    }

    public function test_signed_in_form_only_requests_application_details(): void
    {
        Category::factory()->umkm()->create(['slug' => 'sample-umkm']);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')->get(route('partner-applications.create'))->assertOk();

        $page = HTMLDocument::createFromString($response->getContent());
        $this->assertNull($page->querySelector('input:is([name="name"], [name="email"], [type="password"])'));
        $this->assertNull($page->querySelector('[data-es-password-toggle]'));
        $this->assertNull($page->querySelector('a[href="'.route('login').'"]'));
        $this->assertNotNull($page->querySelector('input#owner_whatsapp'));
        $this->assertSame(route('partner-applications.store'), $page->querySelector('form')->getAttribute('action'));
    }
}

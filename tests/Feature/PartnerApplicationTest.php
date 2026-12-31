<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Database\Seeders\PartnerApplicationSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PartnerApplicationTest extends TestCase
{
    use UsesIsolatedDatabase;

    private const TERMS_VERSION = 'test-terms-2026-11';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'array',
            'partner-registration.enabled' => true,
            'partner-registration.terms_version' => self::TERMS_VERSION,
            'partner-registration.terms_url' => 'https://example.test/partner-terms',
            'partner-registration.category_slugs.umkm' => ['test-umkm'],
            'partner-registration.category_slugs.destination' => ['test-tourism'],
        ]);
    }

    public function test_form_shows_allowed_categories_and_requires_explicit_consent(): void
    {
        $allowedUmkm = $this->eligibleCategory();
        $allowedTourism = Category::factory()->destination()->create(['slug' => 'test-tourism']);
        $unlisted = Category::factory()->umkm()->create();
        $inactive = Category::factory()->umkm()->create(['is_active' => false]);

        config(['partner-registration.category_slugs.umkm' => [$allowedUmkm->slug, $inactive->slug]]);

        $this->get(route('partner-applications.create'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('type="checkbox" name="terms_accepted" value="1" required', false)
            ->assertSee('https://example.test/partner-terms')
            ->assertSee(self::TERMS_VERSION)
            ->assertSee($allowedUmkm->name)
            ->assertSee($allowedTourism->name)
            ->assertDontSee($unlisted->name)
            ->assertDontSee($inactive->name);
    }

    #[TestWith(['0812-3456-7890'])]
    #[TestWith(['812-3456-7890'])]
    #[TestWith(['62812-3456-7890'])]
    #[TestWith(['+62 812-3456-7890'])]
    public function test_new_applicant_is_logged_in_with_a_pending_private_application(string $whatsapp): void
    {
        $category = $this->eligibleCategory();
        $otherUser = User::factory()->create();
        $this->freezeSecond();
        $this->withSession(['_token' => 'before-registration']);
        $previousSessionId = session()->getId();
        $payload = $this->guestFields($category);
        $payload['owner_whatsapp'] = $whatsapp;

        $this->post(route('partner-applications.store'), $payload + [
            'role' => 'admin',
            'status' => 'approved',
            'user_id' => $otherUser->id,
            'terms_accepted_at' => '2000-01-01',
        ])->assertRedirectToRoute('partner-email-verification.check');

        $user = User::query()->where('email', 'pemilik@example.test')->sole();
        $application = PartnerApplication::query()->sole();

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($previousSessionId, session()->getId());
        $this->assertNotSame('before-registration', session()->token());
        $this->assertSame('user', $user->role);
        $this->assertNotSame($payload['password'], $user->password);
        $this->assertTrue(Hash::check($payload['password'], $user->password));
        $this->assertTrue($application->user->is($user));
        $this->assertTrue($application->category->is($category));
        $this->assertSame('+6281234567890', $application->owner_whatsapp);
        $this->assertSame($payload['business_name'], $application->business_name);
        $this->assertSame($payload['business_address'], $application->business_address);
        $this->assertSame(PartnerApplication::STATUS_PENDING, $application->status);
        $this->assertSame(self::TERMS_VERSION, $application->terms_version);
        $this->assertTrue($application->terms_accepted_at->equalTo(now()));
        $this->assertDatabaseCount('umkms', 0);
        $this->assertDatabaseCount('destinations', 0);
        $this->get(route('partner-email-verification.show'))->assertOk()
            ->assertSeeText('pengajuan mitra Anda tetap menunggu peninjauan');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('mitra.dashboard'))->assertForbidden();
    }

    public function test_hash_shaped_password_is_hashed_as_supplied(): void
    {
        $payload = $this->guestFields($this->eligibleCategory());
        $password = Hash::make('kata sandi fixture');

        $this->post(route('partner-applications.store'), array_replace($payload, [
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertRedirectToRoute('partner-email-verification.check');

        $stored = User::query()->sole()->password;
        $this->assertNotSame($password, $stored);
        $this->assertTrue(Hash::check($password, $stored));
    }

    public function test_existing_user_submits_with_the_current_account_and_can_apply_for_a_different_business(): void
    {
        $category = $this->eligibleCategory();
        $user = User::factory()->create();
        $details = $this->applicationFields($category);

        $this->actingAs($user, 'web')->get(route('partner-applications.create'))
            ->assertOk()->assertDontSee('name="password"', false);

        $this->post(route('partner-applications.store'), $details + [
            'email' => 'other@example.test',
            'role' => 'mitra',
        ])->assertRedirectToRoute('partner-applications.create');

        $this->post(route('partner-applications.store'), $details)
            ->assertSessionHasErrors('business_name');

        $this->post(route('partner-applications.store'), array_replace($details, [
            'business_name' => 'Usaha kedua',
        ]))->assertRedirectToRoute('partner-applications.create')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('partner_applications', 2);
        $this->assertSame(2, PartnerApplication::query()->whereBelongsTo($user)->where('status', 'pending')->count());
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_existing_email_requires_sign_in_instead_of_creating_an_account(): void
    {
        $category = $this->eligibleCategory();
        $user = User::factory()->create(['email' => 'pemilik@example.test']);

        $this->post(route('partner-applications.store'), $this->guestFields($category))
            ->assertRedirectToRoute('partner-applications.create')
            ->assertSessionHasErrors(['email' => 'Alamat email ini sudah terdaftar.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
        $this->assertDatabaseCount('partner_applications', 0);
        $this->assertGuest('web');
    }

    public function test_approved_and_admin_accounts_cannot_submit_new_partner_applications(): void
    {
        $category = $this->eligibleCategory();
        foreach (['mitra', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web');
            $this->get(route('partner-applications.create'))->assertForbidden();
            $this->post(route('partner-applications.store'), $this->applicationFields($category))->assertForbidden();
        }

        $this->assertDatabaseCount('partner_applications', 0);
    }

    #[TestWith(['password_confirmation', 'berbeda', 'password', 'Konfirmasi kata sandi harus sama.'])]
    #[TestWith(['owner_whatsapp', 'nomor salah', 'owner_whatsapp', 'Masukkan nomor WhatsApp yang valid dengan awalan 08 atau kode negara.'])]
    #[TestWith(['terms_accepted', null, 'terms_accepted', 'Setujui syarat dan ketentuan untuk mengirim pengajuan.'])]
    #[TestWith(['terms_version', 'old-test-terms', 'terms_version', 'Muat ulang formulir dan tinjau kembali syarat dan ketentuan.'])]
    public function test_invalid_application_input_is_rejected_without_persisting_or_flashing_private_fields(
        string $field, ?string $value, string $errorField, string $error
    ): void {
        $payload = $this->guestFields($this->eligibleCategory());

        if ($value === null) {
            unset($payload[$field]);
        } else {
            $payload[$field] = $value;
        }

        $this->post(route('partner-applications.store'), $payload)
            ->assertRedirectToRoute('partner-applications.create')
            ->assertSessionHasErrors([$errorField => $error])
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation')
            ->assertSessionMissingInput('owner_whatsapp')
            ->assertSessionMissingInput('business_name')
            ->assertSessionMissingInput('business_address');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
        $this->assertGuest('web');
    }

    public function test_categories_must_exist_be_active_and_match_the_approved_type_and_slug(): void
    {
        $eligible = $this->eligibleCategory();
        $inactive = Category::factory()->umkm()->create(['is_active' => false]);
        $unlisted = Category::factory()->umkm()->create();
        $wrongType = Category::factory()->destination()->create();
        config(['partner-registration.category_slugs.umkm' => [$eligible->slug, $inactive->slug, $wrongType->slug]]);

        foreach ([null, $wrongType->id + 1, $inactive->id, $unlisted->id, $wrongType->id] as $categoryId) {
            $this->postJson(route('partner-applications.store'), array_replace($this->guestFields($eligible), [
                'category_id' => $categoryId,
            ]))->assertUnprocessable()->assertJsonPath('errors.category_id.0', 'Pilih kategori usaha yang tersedia untuk pengajuan mitra.');
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    #[TestWith(['enabled', false])]
    #[TestWith(['terms_version', null])]
    #[TestWith(['terms_url', null])]
    #[TestWith(['terms_url', 'http://example.test/partner-terms'])]
    #[TestWith(['terms_url', 'https://fixture:fixture@example.test/partner-terms'])]
    #[TestWith(['category_slugs.umkm', []])]
    public function test_production_registration_stays_closed_without_all_requirements(string $key, mixed $value): void
    {
        $category = $this->eligibleCategory();
        config(['partner-registration.'.$key => $value]);
        $this->app->instance('env', 'production');

        $this->get(route('partner-applications.create'))->assertOk()
            ->assertSeeText('Pendaftaran mitra belum dibuka.')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertDontSeeHtml('action="'.route('partner-applications.store').'"')
            ->assertDontSeeHtml('name="terms_accepted"');
        $this->withSession(['_token' => 'valid-csrf-token'])
            ->post(route('partner-applications.store'), $this->guestFields($category) + [
                '_token' => 'valid-csrf-token',
            ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_post_rejects_missing_csrf_token(): void
    {
        $category = $this->eligibleCategory();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('partner-applications.store'), $this->guestFields($category))->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_rate_limiter_counts_invalid_submissions(): void
    {
        $category = $this->eligibleCategory();
        $this->freezeTime();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('partner-applications.store'), [])->assertUnprocessable();
        }

        $this->postJson(route('partner-applications.store'), $this->guestFields($category))->assertTooManyRequests();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_application_storage_failure_rolls_back_account_and_reports_without_private_details(): void
    {
        $category = $this->eligibleCategory();
        Log::spy();
        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER fail_partner_application BEFORE INSERT ON partner_applications
            BEGIN SELECT RAISE(ABORT, 'test insert failure'); END;
            SQL);

        $payload = $this->guestFields($category);
        $this->postJson(route('partner-applications.store'), $payload)
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Pengajuan belum dapat diproses. Silakan coba lagi nanti.']);
        Log::shouldHaveReceived('error')->once()->with('Penyimpanan registrasi mitra gagal.');
        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_cancelled_application_save_also_rolls_back_the_new_account(): void
    {
        PartnerApplication::creating(static fn (): bool => false);
        $category = $this->eligibleCategory();

        $this->postJson(route('partner-applications.store'), $this->guestFields($category))->assertStatus(503);

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_other_users_cannot_read_an_application_from_registration_routes(): void
    {
        $this->eligibleCategory();
        $this->seed(PartnerApplicationSeeder::class);
        $application = PartnerApplication::query()->sole();

        $this->get(route('partner-applications.create').'/'.$application->id)->assertNotFound();

        $this->actingAs(User::factory()->create(), 'web');
        $this->get(route('partner-applications.create').'/'.$application->id)->assertNotFound();
        $this->get(route('partner-applications.create'))
            ->assertOk()
            ->assertDontSee($application->business_name)
            ->assertDontSee($application->owner_whatsapp)
            ->assertDontSee($application->business_address);
    }

    public function test_tourism_partner_package_becomes_searchable_only_after_profile_publication(): void
    {
        config(['partner-registration.category_slugs.umkm' => ['jasa-wisata']]);
        $category = Category::factory()->umkm()->create(['name' => 'Wisata', 'slug' => 'jasa-wisata']);
        $owner = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('partner-applications.create'))->assertOk()->assertSeeText('Pilih Wisata');
        $this->actingAs($owner)->post(route('partner-applications.store'), $this->applicationFields($category))
            ->assertRedirect()->assertSessionHasNoErrors();
        $application = PartnerApplication::query()->sole();
        $this->assertSame('pending', $application->status);
        $this->actingAs($admin)->post(route('admin.partners.decide', [$application, 'approve']), [
            'district' => 'Cisitu', 'public_address' => 'Jalan Contoh', 'reason' => 'Usaha terverifikasi',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $business = $application->refresh()->approvedUmkm;
        $this->assertSame($owner->id, $business->owner_id);
        $this->assertSame('draft', $business->status);
        $this->get(route('admin.destinations.index', ['status' => 'draft']))->assertOk()->assertSeeText($business->name);

        $this->actingAsGuest()->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirectToRoute('dashboard');
        $this->get(route('mitra.products.create', $business))
            ->assertOk()->assertSeeText('Produk wisata');
        $package = 'Paket Arung Cisitu';
        $this->post(route('mitra.products.store', $business), [
            'name' => $package, 'kind' => 'other', 'unit' => 'orang', 'price_rupiah' => 30000,
            'status' => 'published', 'is_available' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $product = $business->products()->sole();
        $search = route('wisata.index', ['q' => $package]);
        $this->post(route('logout'))->assertRedirect();
        $this->get($search)->assertOk()->assertDontSeeText($business->name);

        $this->actingAs($admin)->patch(route('admin.umkms.update', $business), [
            'name' => $business->name, 'slug' => $business->slug, 'category_id' => $category->id,
            'description' => 'Kunjungan dan wahana', 'district' => 'Cisitu', 'address' => 'Jalan Contoh', 'status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAsGuest()->get($search)->assertOk()->assertSeeText($business->name)
            ->assertSee(route('umkm.show', $business->slug));
        $this->get(route('wisata.index', ['category' => 'jasa-wisata']))->assertOk()->assertSeeText($business->name);
        $this->get(route('wisata.index', ['ticket' => 'free']))->assertOk()->assertDontSeeText($business->name);
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText($package)->assertSeeText('30.000');

        $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirectToRoute('dashboard');
        $this->delete(route('mitra.products.destroy', [$business, $product]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('logout'))->assertRedirect();
        $this->get($search)->assertOk()->assertDontSeeText($business->name);
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertDontSeeText($package);
    }

    private function eligibleCategory(): Category
    {
        return Category::factory()->umkm()->create(['slug' => 'test-umkm']);
    }

    /** @return array{owner_whatsapp: string, business_name: string, category_id: int, business_address: string, terms_accepted: string, terms_version: string} */
    private function applicationFields(Category $category): array
    {
        return [
            'owner_whatsapp' => '0812-3456-7890',
            'business_name' => 'Usaha Calon Mitra',
            'category_id' => $category->id,
            'business_address' => 'Alamat privat calon mitra',
            'terms_accepted' => '1',
            'terms_version' => self::TERMS_VERSION,
        ];
    }

    /** @return array{owner_whatsapp: string, business_name: string, category_id: int, business_address: string, terms_accepted: string, terms_version: string, name: string, email: string, password: string, password_confirmation: string} */
    private function guestFields(Category $category): array
    {
        return $this->applicationFields($category) + [
            'name' => 'Pemilik Usaha',
            'email' => ' Pemilik@Example.test ',
            'password' => 'kata sandi calon mitra',
            'password_confirmation' => 'kata sandi calon mitra',
        ];
    }
}

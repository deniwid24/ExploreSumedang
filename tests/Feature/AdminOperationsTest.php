<?php

namespace Tests\Feature;

use App\Models\BinoQuickPrompt;
use App\Models\Category;
use App\Models\Destination;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_review_heading_and_breadcrumb_escape_plain_text_once(): void
    {
        $this->admin();

        $response = $this->get(route('admin.reviews.index'))->assertOk()
            ->assertSee('Rating &amp; Ulasan</span>', false)
            ->assertSee('<h1>Rating &amp; Ulasan</h1>', false)
            ->assertDontSee('Rating &amp;amp; Ulasan', false);
        $this->assertStringContainsString('<nav aria-label="Breadcrumb"', $response->getContent());

        $heading = $this->blade('<x-explore.admin-operations-heading :title="$label" description="Ulasan" />', [
            'label' => '<em>Nama & Mitra</em>',
        ]);
        $heading->assertSee('&lt;em&gt;Nama &amp; Mitra&lt;/em&gt;', false)->assertDontSee('<em>Nama', false);
    }

    public function test_operations_require_an_admin_and_private_pages_are_not_cached(): void
    {
        $application = $this->application();
        $routes = ['admin.partners.index', 'admin.reviews.index', 'admin.bino.index', 'admin.reports.index', 'admin.reports.export', 'admin.settings.edit'];
        foreach ($routes as $name) {
            $this->get(route($name))->assertRedirectToRoute('admin.login');
        }
        $decision = route('admin.partners.decide', [$application, 'approve']);
        $this->post($decision, $this->approval())->assertRedirectToRoute('admin.login');

        foreach (['user', 'mitra'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($routes as $name) {
                $this->get(route($name))->assertForbidden();
            }
            $this->get(route('admin.partners.show', $application))->assertForbidden();
            $this->post($decision, $this->approval())->assertForbidden();
            $this->patch(route('admin.settings.update'), ['name' => 'Tidak sah'])->assertForbidden();
            $this->patch(route('admin.settings.password'), $this->passwordFields())->assertForbidden();
        }

        $this->admin();
        foreach ($routes as $name) {
            $response = $this->get(route($name))->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        }
        $this->get(route('admin.partners.show', 999999))->assertNotFound();
        $this->assertDatabaseCount('umkms', 0);
    }

    public function test_admin_can_store_quick_prompt_and_profile_photo(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->post(route('admin.bino.quick-prompt.store'), [
            'label' => 'Kuliner Tanjungsari',
            'prompt' => 'Rekomendasikan kuliner di Tanjungsari',
            'icon' => 'food',
        ])->assertRedirectToRoute('admin.bino.index')->assertSessionHasNoErrors();

        $prompt = BinoQuickPrompt::query()->where('label', 'Kuliner Tanjungsari')->firstOrFail();
        $this->assertSame('food', $prompt->icon);
        $this->get(route('bino-ai.index'))->assertOk()->assertSeeText('Kuliner Tanjungsari');

        $this->post(route('admin.settings.photo.update'), [
            'photo' => UploadedFile::fake()->createWithContent(
                'admin.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC1EQVR42mP8/x8AAwMCAO+pClsAAAAASUVORK5CYII='),
            ),
        ])->assertRedirectToRoute('admin.settings.edit')->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertNotNull($admin->profile_photo_path);
        Storage::disk('local')->assertExists($admin->profile_photo_path);
        $this->get(route('admin.settings.photo'))->assertOk();
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee(route('admin.settings.photo'), false);
    }

    public function test_approval_creates_a_single_owned_draft_and_preserves_the_review_audit(): void
    {
        $application = $this->application();
        $this->assertFalse(config('partner-registration.enabled'));
        $admin = $this->admin();
        $url = route('admin.partners.decide', [$application, 'approve']);

        $this->post($url, $this->approval())
            ->assertRedirectToRoute('admin.partners.show', $application)->assertSessionHasNoErrors();

        $application->refresh();
        $owner = $application->user;
        $business = $application->approvedUmkm;
        $this->assertSame('mitra', $owner->role);
        $this->assertSame(1, $owner->session_revision);
        $this->assertSame('approved', $application->status);
        $this->assertSame($admin->id, $application->reviewed_by);
        $this->assertNotNull($application->reviewed_at);
        $this->assertSame($this->approval()['reason'], $application->decision_reason);
        $this->assertSame($owner->id, $business->owner_id);
        $this->assertSame('draft', $business->status);
        $this->assertNull($business->published_at);
        $this->assertNull($business->contact_phone);
        $this->assertSame('Jalan Pasar QA', $business->address);
        $this->get(route('umkm.show', $business->slug))->assertNotFound();

        $this->postJson($url, $this->approval())->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->assertDatabaseCount('umkms', 1);

        $other = User::factory()->create(['role' => 'mitra']);
        $this->assertTrue(Gate::forUser($owner)->allows('view', $business));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $business));
        $this->assertFalse(Gate::forUser($other)->allows('view', $business));
        $this->assertFalse(Gate::forUser($other)->allows('update', $business));
        $business->delete();
        $this->assertFalse(Gate::forUser($owner)->allows('update', $business));

        $this->clearBrowser();
        $this->login($owner);
        $this->get(route('account'))->assertOk()
            ->assertSeeText([$application->business_name, 'Disetujui', 'Buka Dashboard Mitra'])
            ->assertDontSeeText($application->decision_reason);
    }

    #[TestWith(['unverified'])]
    #[TestWith(['ownership'])]
    #[TestWith(['duplicate'])]
    #[TestWith(['role'])]
    #[TestWith(['inactive'])]
    #[TestWith(['unlisted'])]
    #[TestWith(['destination'])]
    public function test_approval_prohibits_state_conflicts(string $problem): void
    {
        $application = $this->application();
        $user = $application->user;
        match ($problem) {
            'unverified' => $user->forceFill(['email_verified_at' => null])->save(),
            'ownership' => Umkm::factory()->for($user, 'owner')->create()->delete(),
            'duplicate' => PartnerApplication::factory()->for($user)->create(['terms_version' => 'qa']),
            'role' => $user->forceFill(['role' => 'admin'])->save(),
            'inactive' => $application->category->update(['is_active' => false]),
            'unlisted' => config(['partner-registration.category_slugs.umkm' => []]),
            'destination' => $this->assignDestinationCategory($application),
        };
        $this->admin();
        $this->postJson(route('admin.partners.decide', [$application, 'approve']), $this->approval())
            ->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertNull($application->fresh()->approved_umkm_id);
        $this->assertSame($user->role, $user->fresh()->role);
        $this->assertSame(0, $user->fresh()->session_revision);
    }

    public function test_rejection_and_validation_never_allow_assigning_privileged_fields(): void
    {
        $application = $this->application(User::factory()->unverified()->create());
        $admin = $this->admin();
        $url = route('admin.partners.decide', [$application, 'reject']);
        $this->postJson($url, ['reason' => 'Ditolak', 'role' => 'mitra', 'owner_id' => 42, 'status' => 'approved'])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'owner_id', 'status']);

        $this->post($url, ['reason' => 'Data belum memenuhi syarat'])->assertRedirectToRoute('admin.partners.show', $application);
        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertSame('user', $application->user->fresh()->role);
        $this->assertNull($application->user->fresh()->email_verified_at);
        $this->assertSame($admin->id, $application->fresh()->reviewed_by);
        $this->assertDatabaseCount('umkms', 0);
    }

    public function test_failed_decision_write_rolls_back_the_draft_and_role_without_exposing_data(): void
    {
        $application = $this->application();
        $this->admin();
        DB::unprepared("CREATE TEMP TRIGGER qa_fail_review BEFORE UPDATE ON partner_applications BEGIN SELECT RAISE(ABORT, 'QA failure'); END");
        $response = $this->postJson(route('admin.partners.decide', [$application, 'approve']), $this->approval())
            ->assertStatus(503);
        $response->assertDontSee('QA failure')->assertDontSee($this->approval()['public_address']);
        $this->assertDatabaseCount('umkms', 0);
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame('user', $application->user->fresh()->role);
        $this->assertSame(0, $application->user->fresh()->session_revision);
    }

    public function test_suspension_revokes_active_sessions_and_remember_tokens_without_unpublishing_businesses(): void
    {
        $application = $this->application();
        $admin = $this->admin();
        $this->post(route('admin.partners.decide', [$application, 'approve']), $this->approval())->assertSessionHasNoErrors();
        $application->refresh();
        $partner = $application->user;
        $business = $application->approvedUmkm;
        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();

        $this->clearBrowser();
        $login = $this->login($partner, remember: true);
        $oldSession = $login->getCookie(config('session.cookie'))->getValue();
        $recaller = Auth::guard('web')->getRecallerName();
        $rememberCookie = $login->getCookie($recaller)->getValue();
        $this->get(route('mitra.dashboard'))->assertOk();

        $this->clearBrowser();
        $this->login($admin);
        $this->post(route('admin.partners.decide', [$application, 'suspend']), ['reason' => 'Verifikasi ulang diperlukan'])
            ->assertRedirectToRoute('admin.partners.show', $application)->assertSessionHasNoErrors();
        $partner->refresh();
        $this->assertTrue($partner->isSuspendedPartner());
        $this->assertSame($admin->id, $partner->partner_suspended_by);
        $this->assertSame('Verifikasi ulang diperlukan', $partner->partner_suspension_reason);
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertFalse(Gate::forUser($partner)->allows('update', $business));
        $this->get(route('umkm.show', $business->slug))->assertOk();

        $this->clearBrowser();
        $this->withCookie(config('session.cookie'), $oldSession)->get(route('account'))
            ->assertRedirectToRoute('login')->assertSessionHas('partner_account_suspended');
        $this->withCookie(config('session.cookie'), session()->getId())->get(route('login'))->assertOk()
            ->assertSeeText('Akses akun mitra ditangguhkan.')
            ->assertDontSeeText($partner->partner_suspension_reason);
        $this->clearBrowser();
        $this->withCookie($recaller, $rememberCookie)->get(route('mitra.dashboard'))->assertRedirectToRoute('login');
        $this->clearBrowser();
        $this->post(route('login.store'), ['email' => $partner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_applicant_contact_data_is_only_shown_in_admin_detail_and_decision_reasons_are_not_flashed(): void
    {
        $application = $this->application();
        $this->admin();
        $this->get(route('admin.partners.index', ['q' => '%', 'category' => $application->category_id, 'email_status' => 'verified']))
            ->assertOk()->assertSeeText($application->business_name)->assertDontSeeText($application->user->email)
            ->assertDontSeeText($application->owner_whatsapp)->assertDontSeeText($application->business_address);
        $this->get(route('admin.partners.show', $application))->assertOk()->assertSeeText($application->user->email)
            ->assertSeeText($application->owner_whatsapp)->assertSeeText($application->business_address);
        $this->post(route('admin.partners.decide', [$application, 'approve']), ['public_address' => 'Alamat penting', 'reason' => 'Alasan privat'])
            ->assertSessionHasErrors('district');
        $this->assertNull(session()->getOldInput('public_address'));
        $this->assertNull(session()->getOldInput('reason'));
    }

    public function test_bino_lists_only_public_catalog_sources_and_admin_reviews_have_an_empty_state(): void
    {
        $application = $this->application();
        $category = $application->category;
        Umkm::factory()->for($category)->create(['name' => 'Usaha Sumber', 'status' => 'published', 'published_at' => now()->subDay()]);
        Umkm::factory()->for($category)->create(['name' => 'Usaha Privat']);
        Destination::factory()->create(['name' => 'Wisata Sumber', 'status' => 'published', 'published_at' => now()->subDay()]);
        $this->admin();
        $this->get(route('admin.bino.index'))->assertOk()->assertSeeText('Usaha Sumber')->assertSeeText('Wisata Sumber')
            ->assertDontSeeText('Usaha Privat')->assertDontSeeText($application->user->email)->assertDontSeeText($application->business_address);
        $this->get(route('admin.bino.index', ['source' => 'kuliner']))->assertOk()->assertSeeText('Usaha Sumber')->assertDontSeeText('Wisata Sumber');
        $this->get(route('admin.reviews.index'))->assertOk()->assertSeeText('Belum ada ulasan yang dikirim.');
    }

    public function test_report_filters_inclusive_creation_dates_and_sanitizes_csv_while_excluding_private_fields(): void
    {
        $application = $this->application();
        $category = $application->category;
        $category->update(['name' => "\t=1+1"]);
        $application->forceFill(['created_at' => '2026-11-02 23:59:59'])->save();
        Umkm::factory()->for($category)->create(['created_at' => '2026-11-02 00:00:00']);
        Umkm::factory()->for($category)->create(['created_at' => '2026-11-03 00:00:00']);
        Umkm::factory()->create(['created_at' => '2026-11-02 00:00:00']);
        $filters = ['from' => '2026-11-02', 'to' => '2026-11-02', 'category' => $category->id];
        $this->admin();
        $html = $this->get(route('admin.reports.index', $filters))->assertOk();
        $this->assertSame(1, $html->viewData('report')['sections']['UMKM']['Total']);
        $this->assertSame(1, $html->viewData('report')['sections']['Pengajuan mitra']['Menunggu']);
        $this->assertSame(["\t=1+1 (kuliner)" => 1], $html->viewData('report')['sections']['Kategori UMKM']);

        $response = $this->get(route('admin.reports.export', $filters))->assertOk()->assertDownload('laporan-exploresumedang.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("' =1+1", $csv);
        $this->assertStringContainsString('UMKM,Total,1', $csv);
        $this->assertStringContainsString("' =1+1 (kuliner)", $csv);
        foreach ([$application->user->email, $application->owner_whatsapp, $application->business_address, 'remember_token', 'password'] as $private) {
            $this->assertStringNotContainsString($private, $csv);
        }

        $this->getJson(route('admin.reports.export', ['from' => '2026-12-01', 'to' => '2026-11-01', 'category' => 99999]))
            ->assertUnprocessable()->assertJsonValidationErrors(['to', 'category']);
        for ($i = 0; $i < 4; $i++) {
            $this->get(route('admin.reports.export'))->assertOk();
        }
        $this->get(route('admin.reports.export'))->assertTooManyRequests();
    }

    public function test_password_change_checks_current_password_and_revokes_the_other_session_and_remember_cookie(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = $this->login($admin, remember: true);
        $cookieName = config('session.cookie');
        $firstSession = $first->getCookie($cookieName)->getValue();
        $recaller = Auth::guard('web')->getRecallerName();
        $oldRecaller = $first->getCookie($recaller)->getValue();
        $this->clearBrowser();
        $second = $this->login($admin)->getCookie($cookieName)->getValue();
        $this->assertNotSame($firstSession, $second);
        $this->clearBrowser();
        $this->withCookie($cookieName, $firstSession)->get(route('admin.settings.edit'))->assertOk();
        $this->clearBrowser();
        $this->withCookie($cookieName, $second)->get(route('admin.settings.edit'))->assertOk();

        $this->patch(route('admin.settings.update'), ['name' => 'Administrator QA'])->assertSessionHasNoErrors();
        $this->patchJson(route('admin.settings.update'), ['name' => 'Manipulasi', 'role' => 'user', 'email' => 'qa-invalid@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'email']);
        $this->assertSame('Administrator QA', $admin->fresh()->name);
        $this->assertSame('admin', $admin->fresh()->role);

        $route = route('admin.settings.password');
        $this->patch($route, ['current_password' => 'salah'] + $this->passwordFields())->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
        $this->assertNull(session()->getOldInput('current_password'));
        $this->assertNull(session()->getOldInput('password'));

        $changed = $this->patch($route, $this->passwordFields())->assertRedirectToRoute('admin.settings.edit')->assertSessionHasNoErrors();
        $newSession = $changed->getCookie($cookieName)->getValue();
        $this->assertNotSame($second, $newSession);
        $this->assertTrue(Hash::check($this->passwordFields()['password'], $admin->fresh()->password));

        $this->clearBrowser();
        $this->withCookie($recaller, $oldRecaller)->get(route('admin.settings.edit'))->assertRedirectToRoute('admin.login');
        $this->clearBrowser();
        $this->withCookie($cookieName, $firstSession)->get(route('admin.settings.edit'))->assertRedirectToRoute('admin.login');
        $this->clearBrowser();
        $this->withCookie($cookieName, $newSession)->get(route('admin.settings.edit'))->assertOk()->assertSeeText('Administrator QA');
    }

    public function test_approval_and_password_forms_keep_csrf_and_password_changes_are_rate_limited(): void
    {
        $application = $this->application();
        $this->admin();
        $route = route('admin.settings.password');
        $guard = $this->app->make(PreventRequestForgery::class);
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->post(route('admin.partners.decide', [$application, 'approve']), $this->approval())->assertStatus(419);
        $this->patch($route, $this->passwordFields())->assertStatus(419);
        $this->app->instance(PreventRequestForgery::class, $guard);

        for ($i = 0; $i < 5; $i++) {
            $this->patchJson($route, ['current_password' => 'salah'] + $this->passwordFields())->assertUnprocessable();
        }
        $this->patchJson($route, $this->passwordFields())->assertTooManyRequests();
    }

    private function application(?User $user = null): PartnerApplication
    {
        config(['partner-registration.category_slugs.umkm' => ['kuliner'], 'partner-registration.enabled' => false]);
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);

        return PartnerApplication::factory()->for($user ?? User::factory()->create())->for($category)->create([
            'terms_version' => 'qa', 'business_name' => 'Usaha 100% QA', 'business_address' => 'Alamat pribadi QA',
        ]);
    }

    private function assignDestinationCategory(PartnerApplication $application): void
    {
        config(['partner-registration.category_slugs.destination' => ['alam']]);
        $application->category()->associate(Category::factory()->destination()->create(['slug' => 'alam']))->save();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        return $admin;
    }

    private function approval(): array
    {
        return ['reason' => 'Bukti telah diperiksa', 'district' => 'Cimalaka', 'public_address' => 'Jalan Pasar QA'];
    }

    private function passwordFields(): array
    {
        return ['current_password' => 'password', 'password' => 'Uji sandi baru 2026', 'password_confirmation' => 'Uji sandi baru 2026'];
    }

    private function login(User $user, bool $remember = false): TestResponse
    {
        return $this->post(route($user->role === 'admin' ? 'admin.login.store' : 'login.store'), [
            'email' => $user->email, 'password' => 'password', 'remember' => $remember,
        ])->assertRedirectToRoute('dashboard')->assertSessionHasNoErrors();
    }

    private function clearBrowser(): void
    {
        Auth::forgetGuards();
        session()->flush();
        $this->defaultCookies = [];
    }
}

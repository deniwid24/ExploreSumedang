<?php

namespace Tests\MySql;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlAuthenticationTest extends MySqlTestCase
{
    use UsesMySqlSchema;

    public function test_public_registration_and_login_on_guarded_mysql_enforce_user_role_and_unique_email(): void
    {
        $email = fake()->unique()->safeEmail();
        $password = 'kata sandi aman untuk tes';
        $payload = [
            'name' => 'Anggota MySQL', 'email' => strtoupper($email), 'role' => 'admin',
            'password' => $password, 'password_confirmation' => $password,
        ];

        $this->post(route('register.store'), $payload)->assertRedirectToRoute('dashboard');
        $user = User::query()->where('email', $email)->sole();
        $this->assertSame($email, $user->email);
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest('web');
        $this->post(route('register.store'), $payload)->assertRedirectToRoute('register')->assertSessionHasErrors('email');

        $this->post(route('login.store'), ['email' => $email, 'password' => $password])->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user, 'web');
        $this->get(route('dashboard'))->assertRedirectToRoute('account');
    }

    public function test_partner_application_can_be_verified_approved_and_seen_from_the_owners_account(): void
    {
        $applicant = User::factory()->unverified()->create();
        $category = Category::factory()->umkm()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $termsVersion = 'qa-mysql';
        $payload = [
            'owner_whatsapp' => '081234567890',
            'business_name' => 'Etalase Uji MySQL',
            'category_id' => $category->id,
            'business_address' => 'Alamat pengajuan sintetis',
            'terms_accepted' => '1',
            'terms_version' => $termsVersion,
        ];
        config([
            'partner-registration.enabled' => false,
            'partner-registration.terms_version' => $termsVersion,
            'partner-registration.terms_url' => 'https://example.test/syarat-ketentuan-mitra',
            'partner-registration.category_slugs.umkm' => [$category->slug],
        ]);

        $this->actingAs($applicant->fresh())->get(route('partner-applications.create'))->assertOk()
            ->assertSeeText('Pendaftaran mitra belum dibuka.');
        $this->post(route('partner-applications.store'), $payload)->assertNotFound();
        $this->assertFalse($applicant->partnerApplications()->exists());

        config(['partner-registration.enabled' => true]);
        $this->get(route('partner-applications.create'))->assertOk()->assertSeeText($category->name);
        $this->postJson(route('partner-applications.store'), array_replace($payload, ['terms_version' => 'qa-old']))
            ->assertUnprocessable()->assertJsonValidationErrors('terms_version');
        $this->post(route('partner-applications.store'), $payload)->assertRedirectToRoute('partner-email-verification.check');
        $application = $applicant->partnerApplications()->sole();
        $this->assertSame($termsVersion, $application->terms_version);
        $this->get(route('account'))->assertOk()->assertSeeText('Menunggu persetujuan');

        $this->post(route('partner-email-verification.resend'))->assertRedirectToRoute('partner-email-verification.show');
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $this->assertCount(1, $transport->messages());
        $body = $transport->messages()->sole()->getOriginalMessage()->getTextBody();
        $this->assertSame(1, preg_match('/adalah ([0-9]{6})\./', $body, $matches));
        $this->post(route('partner-email-verification.store'), ['otp' => $matches[1]])->assertRedirectToRoute('dashboard');
        $this->assertTrue($applicant->fresh()->hasVerifiedEmail());

        $this->actingAs($admin)->post(route('admin.partners.decide', [$application, 'approve']), [
            'reason' => 'Data sintetis ditinjau', 'district' => 'Cimalaka', 'public_address' => 'Jalan QA',
        ])->assertRedirectToRoute('admin.partners.show', $application)->assertSessionHasNoErrors();
        $this->assertSame(PartnerApplication::STATUS_APPROVED, $application->fresh()->status);
        $this->assertSame($applicant->id, $application->fresh()->approvedUmkm->owner_id);
        $this->get(route('account'))->assertOk()->assertDontSeeText($payload['business_name']);

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->post(route('login.store'), ['email' => $applicant->email, 'password' => 'password'])->assertRedirectToRoute('dashboard');
        $this->get(route('account'))->assertOk()->assertSeeText([$payload['business_name'], 'Disetujui', 'Buka Dashboard Mitra']);
        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}

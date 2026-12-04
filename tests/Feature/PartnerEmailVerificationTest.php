<?php

namespace Tests\Feature;

use App\Http\PartnerEmailVerification;
use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PartnerEmailVerificationTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'array',
            'partner-registration.terms_version' => 'otp-test-v1',
            'partner-registration.terms_url' => 'https://example.test/partner-terms',
            'partner-registration.category_slugs.umkm' => ['otp-test-umkm'],
        ]);
    }

    public function test_new_application_commits_account_and_pending_application_before_otp_delivery(): void
    {
        $this->freezeSecond();
        config(['mail.to.address' => 'global-redirect@example.test']);
        $payload = $this->registrationFields();
        $databaseStateAtDelivery = null;
        Event::listen(MessageSending::class, static function () use (&$databaseStateAtDelivery): void {
            $databaseStateAtDelivery = [
                DB::transactionLevel(),
                User::query()->whereNull('email_verified_at')->count(),
                PartnerApplication::query()->where('status', 'pending')->count(),
                DB::table('partner_email_challenges')->count(),
            ];
        });

        $this->post(route('partner-applications.store'), $payload)
            ->assertRedirectToRoute('partner-email-verification.check')
            ->assertSessionHas('partner_email_notice', 'Kode verifikasi telah dikirim ke email akun Anda.');

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame([0, 1, 1, 1], $databaseStateAtDelivery);
        $this->assertSame('user', $user->role);
        $this->assertSame($user->id, PartnerApplication::query()->sole()->user_id);

        $mail = $this->lastMail();
        $code = $this->lastCode();
        $this->assertSame($user->email, $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('ExploreSumedang', $mail->getSubject());
        $this->assertStringContainsString('10 menit', $mail->getTextBody());
        $this->assertStringContainsString('abaikan email ini', $mail->getTextBody());
        $this->assertStringNotContainsString($payload['password'], $mail->getTextBody());
        $this->assertStringNotContainsString($payload['business_address'], $mail->getTextBody());

        $challenge = DB::table('partner_email_challenges')->sole();
        $this->assertNotContains($code, (array) $challenge);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $challenge->verifier);
        $this->assertNotSame(hash('sha256', $code), $challenge->verifier);
        $this->assertSame(now()->addMinutes(10)->timestamp, $challenge->expires_at);
        $this->assertSame(now()->addMinute()->timestamp, $challenge->resend_available_at);

        $this->get(route('partner-email-verification.check'))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText('p****k@example.test')->assertDontSee($user->email)->assertDontSee($code)
            ->assertSeeText('Layanan email menerima kode verifikasi 6 digit untuk dikirim.')
            ->assertSee(route('partner-email-verification.show'));
        $this->get(route('partner-email-verification.check'))->assertOk()
            ->assertDontSeeText('Layanan email menerima kode verifikasi');
        $this->get(route('partner-email-verification.show'))->assertOk()->assertDontSee($code)
            ->assertSee('autocomplete="one-time-code"', false)->assertSee('inputmode="numeric"', false);
        $this->get(route('partner-email-verification.show'))->assertOk();
        $this->assertCount(1, $this->transport()->messages());
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_initial_challenge_waits_for_the_outermost_registration_commit(): void
    {
        $payload = $this->registrationFields();
        DB::beginTransaction();

        $this->post(route('partner-applications.store'), $payload)
            ->assertRedirectToRoute('partner-email-verification.check');

        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->assertCount(0, $this->transport()->messages());

        DB::commit();

        $this->assertDatabaseCount('partner_email_challenges', 1);
        $this->assertCount(1, $this->transport()->messages());
    }

    public function test_application_storage_failure_creates_no_account_challenge_or_email(): void
    {
        $payload = $this->registrationFields();
        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER reject_application BEFORE INSERT ON partner_applications
            BEGIN SELECT RAISE(ABORT, 'application insert failed'); END;
            SQL);

        $this->postJson(route('partner-applications.store'), $payload)->assertServiceUnavailable();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('partner_applications', 0);
        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->assertCount(0, $this->transport()->messages());
        $this->assertGuest('web');
    }

    public function test_unverified_existing_account_receives_otp_at_its_own_address_without_a_second_account(): void
    {
        $user = User::factory()->unverified()->create();
        $payload = $this->registrationFields();
        $this->actingAs($user, 'web');

        $this->post(route('partner-applications.store'), $payload)
            ->assertRedirectToRoute('partner-email-verification.check');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('partner_applications', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertSame($user->email, $this->lastMail()->getTo()[0]->getAddress());
    }

    public function test_verified_applicant_keeps_existing_registration_redirect_and_receives_no_new_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->post(route('partner-applications.store'), $this->registrationFields())
            ->assertRedirectToRoute('partner-applications.create')
            ->assertSessionHas('partner_application_submitted', true);

        $this->get(route('partner-email-verification.show'))->assertRedirectToRoute('dashboard');
        $this->resend()->assertRedirectToRoute('dashboard');
        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->assertCount(0, $this->transport()->messages());
        $this->assertTrue($user->fresh()->email_verified_at->equalTo($user->email_verified_at));
    }

    public function test_prior_applicant_can_resume_from_account_with_registration_disabled_by_default(): void
    {
        $user = $this->applicant();

        $this->assertFalse(config('partner-registration.enabled'));
        $this->get(route('partner-applications.create'))->assertOk()->assertSeeText('Pendaftaran mitra belum dibuka.');
        $this->post(route('partner-applications.store'))->assertNotFound();

        $this->actingAs($user, 'web')->get(route('account'))
            ->assertOk()->assertSee(route('partner-email-verification.show'));
        $this->get(route('partner-email-verification.show'))->assertOk()
            ->assertSee('Kirim kode baru untuk memverifikasi email akun Anda.');
        $this->assertCount(0, $this->transport()->messages());

        $this->issue();
        $this->verify($this->lastCode())->assertRedirectToRoute('dashboard');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->actingAs($user->fresh())->get(route('account'))->assertOk()
            ->assertSeeText(['Email terverifikasi', 'Menunggu persetujuan'])
            ->assertDontSeeHtml('href="'.route('partner-email-verification.show').'"');
    }

    public function test_guests_and_users_without_their_own_pending_application_cannot_access_otp(): void
    {
        $otherUser = $this->applicant();
        $user = User::factory()->unverified()->create();
        PartnerApplication::factory()->for($user)->create(['status' => 'rejected']);

        $this->get(route('partner-email-verification.show'))->assertRedirectToRoute('login');
        $this->get(route('partner-email-verification.check'))->assertRedirectToRoute('login');
        $this->verify('012345')->assertRedirectToRoute('login');
        $this->resend()->assertRedirectToRoute('login');

        $this->actingAs($user, 'web')->get(route('partner-email-verification.show'))->assertForbidden();
        $this->get(route('partner-email-verification.check'))->assertForbidden();
        $payload = ['user_id' => $otherUser->id, 'email' => $otherUser->email];
        $this->postJson(route('partner-email-verification.store'), $payload + ['otp' => '012345'])->assertForbidden();
        $this->postJson(route('partner-email-verification.resend'), $payload)->assertForbidden();

        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->assertCount(0, $this->transport()->messages());
    }

    public function test_correct_code_with_leading_zero_is_consumed_once_and_only_verifies_email(): void
    {
        $this->freezeSecond();
        $this->useCodes('012345');
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();
        $this->assertSame('012345', $this->lastCode());

        $this->post(route('partner-email-verification.store'), [
            'otp' => '012345', 'role' => 'mitra', 'status' => 'approved',
        ])->assertRedirectToRoute('dashboard')->assertSessionMissingInput('otp');

        $verifiedAt = $user->fresh()->email_verified_at;
        $this->assertTrue($verifiedAt->equalTo(now()));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'user']);
        $this->assertDatabaseHas('partner_applications', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('mitra.dashboard'))->assertForbidden();

        $this->travel(1)->second();
        $this->verify('012345')->assertRedirectToRoute('partner-email-verification.show')->assertSessionHasErrors('otp');
        $this->assertTrue($user->fresh()->email_verified_at->equalTo($verifiedAt));
    }

    #[TestWith([123456])]
    #[TestWith([' 012345 '])]
    #[TestWith(['01234a'])]
    public function test_otp_input_must_be_a_string_of_exactly_six_digits(mixed $otp): void
    {
        $user = $this->applicant();

        $this->actingAs($user, 'web')->postJson(route('partner-email-verification.store'), ['otp' => $otp])
            ->assertUnprocessable()->assertJsonPath('errors.otp.0', 'Masukkan kode verifikasi enam digit.');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_query_string_cannot_supply_otp_and_wrong_body_code_is_not_flashed(): void
    {
        $this->useCodes('012345');
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();

        $this->postJson(route('partner-email-verification.store', ['otp' => '012345']))
            ->assertUnprocessable()->assertJsonPath('errors.otp.0', 'Masukkan kode verifikasi enam digit.')
            ->assertDontSee('012345');

        $this->verify('654321')->assertRedirectToRoute('partner-email-verification.show')
            ->assertSessionHasErrors(['otp' => 'Kode verifikasi tidak valid atau sudah tidak berlaku.'])
            ->assertSessionMissingInput('otp');
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id, 'attempts' => 1]);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_guest_verification_redirect_does_not_store_query_in_session_urls(): void
    {
        $url = route('partner-email-verification.show');

        $this->get($url.'?otp=012345')
            ->assertRedirectToRoute('login')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSessionMissing('url.intended')
            ->assertSessionHas('_previous.url', $url);
    }

    public function test_authenticated_verification_page_stores_only_its_canonical_url(): void
    {
        $user = $this->applicant();
        $url = route('partner-email-verification.show');

        $this->actingAs($user, 'web')->get($url.'?otp=012345')
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSessionHas('_previous.url', $url)
            ->assertDontSee('012345');
    }

    public function test_otp_is_rejected_at_the_expiration_boundary(): void
    {
        $this->freezeSecond();
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();
        $code = $this->lastCode();

        $this->travel(10)->minutes();
        $this->verify($code)->assertSessionHasErrors('otp');

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id, 'attempts' => 0]);
    }

    public function test_another_applicants_code_cannot_verify_the_signed_in_account(): void
    {
        $this->useCodes('012345', '345678');
        $user = $this->applicant();
        $otherUser = $this->applicant();
        $this->actingAs($otherUser, 'web');
        $this->issue();
        $otherCode = $this->lastCode();
        $this->actingAs($user, 'web');
        $this->issue();

        $this->postJson(route('partner-email-verification.store'), [
            'otp' => $otherCode, 'user_id' => $otherUser->id, 'email' => $otherUser->email,
        ])->assertUnprocessable()->assertDontSee($otherCode);

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($otherUser->fresh()->email_verified_at);
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id, 'attempts' => 1]);
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $otherUser->id, 'attempts' => 0]);
    }

    public function test_challenge_cannot_verify_a_changed_email_address(): void
    {
        $this->freezeSecond();
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();
        $oldCode = $this->lastCode();
        User::query()->whereKey($user->id)->update(['email' => 'changed@example.test']);

        $this->verify($oldCode)->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);

        $this->travel(60)->seconds();
        $this->issue();
        $this->assertSame('changed@example.test', $this->lastMail()->getTo()[0]->getAddress());
        $this->verify($this->lastCode())->assertRedirectToRoute('dashboard');
    }

    public function test_five_incorrect_codes_lock_the_challenge_even_when_the_next_code_is_correct(): void
    {
        $this->useCodes('012345');
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->verify('654321')->assertSessionHasErrors('otp');
        }
        $this->verify('012345')->assertSessionHasErrors('otp');

        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id, 'attempts' => 5]);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_rate_limit_survives_a_new_session_and_ip(): void
    {
        $this->freezeSecond();
        $user = $this->applicant();
        $this->actingAs($user, 'web');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('partner-email-verification.store'))->assertUnprocessable();
        }

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest('web');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirectToRoute('dashboard');
        $this->postJson(route('partner-email-verification.store'), ['otp' => '012345'])
            ->assertTooManyRequests()->assertHeader('Retry-After', '60')->assertDontSee('012345');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_rate_limit_applies_across_accounts_on_the_same_ip(): void
    {
        $this->freezeSecond();

        for ($account = 0; $account < 4; $account++) {
            $this->actingAs($this->applicant(), 'web');
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $this->postJson(route('partner-email-verification.store'))->assertUnprocessable();
            }
        }

        $this->actingAs($this->applicant(), 'web')
            ->postJson(route('partner-email-verification.store'))
            ->assertTooManyRequests()->assertHeader('Retry-After', '60');
    }

    public function test_resend_does_not_reset_the_verification_rate_limit(): void
    {
        $this->freezeSecond();
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();
        $this->travel(59)->seconds();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('partner-email-verification.store'))->assertUnprocessable();
        }

        $this->travel(1)->second();
        $this->issue();
        $this->verify($this->lastCode())->assertTooManyRequests()->assertHeader('Retry-After', '59');
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id, 'attempts' => 0]);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_is_throttled_if_the_counter_returns_a_value_above_the_limit(): void
    {
        $user = $this->applicant();
        $limiter = Mockery::mock(CacheRateLimiter::class, [Cache::store('array')])->makePartial();
        $limiter->shouldReceive('hit')
            ->with('partner-otp-verify:user:'.$user->id, 60)->once()->andReturn(11);
        RateLimiter::swap($limiter);

        $this->actingAs($user, 'web')->postJson(route('partner-email-verification.store'))
            ->assertTooManyRequests();
    }

    public function test_otp_rate_limits_can_use_database_cache_with_shared_locks(): void
    {
        config(['cache.limiter' => 'database']);
        $user = $this->applicant();
        $this->actingAs($user, 'web');

        $this->issue();
        $this->verify($this->lastCode())->assertRedirectToRoute('dashboard');

        $this->assertSame(1, RateLimiter::attempts('partner-otp-send:user:'.$user->id));
        $this->assertSame(1, RateLimiter::attempts('partner-otp-verify:user:'.$user->id));
        $this->assertDatabaseCount('cache_locks', 0);
    }

    public function test_resend_enforces_sixty_seconds_and_invalidates_previous_code(): void
    {
        $this->freezeSecond();
        $this->useCodes('012345', '012345', '345678');
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();

        $this->travel(59)->seconds();
        $this->resend()->assertTooManyRequests()->assertHeader('Retry-After', '1');
        $this->assertCount(1, $this->transport()->messages());

        $this->travel(1)->second();
        $this->issue();
        $this->assertSame('345678', $this->lastCode());
        $this->assertDatabaseCount('partner_email_challenges', 1);

        $this->verify('012345')->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->verify('345678')->assertRedirectToRoute('dashboard');
    }

    public function test_initial_delivery_and_resends_share_a_fifteen_minute_account_limit_across_ips(): void
    {
        $this->freezeSecond();
        $this->post(route('partner-applications.store'), $this->registrationFields())
            ->assertRedirectToRoute('partner-email-verification.check');

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->travel(60)->seconds();
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt]);
            $this->issue();
        }

        $this->travel(60)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->resend()->assertTooManyRequests()->assertHeader('Retry-After', '600');
        $this->assertCount(5, $this->transport()->messages());

        $this->travel(600)->seconds();
        $this->issue();
        $this->assertCount(6, $this->transport()->messages());
    }

    public function test_delivery_ip_limit_applies_across_distinct_accounts(): void
    {
        $this->freezeSecond();
        $category = Category::factory()->umkm()->create();

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $user = User::factory()->unverified()->create();
            PartnerApplication::factory()->for($user)->for($category)->create();
            $this->actingAs($user, 'web');
            $this->issue();
        }

        $blockedUser = $this->applicant();
        $this->actingAs($blockedUser, 'web');
        $this->resend()->assertTooManyRequests()->assertHeader('Retry-After', '900');
        $this->assertDatabaseMissing('partner_email_challenges', ['user_id' => $blockedUser->id]);
        $this->assertCount(20, $this->transport()->messages());
        $this->assertSame(0, RateLimiter::attempts('partner-otp-send:user:'.$blockedUser->id));
    }

    public function test_otp_post_routes_require_csrf_and_do_not_echo_the_code(): void
    {
        config(['app.debug' => true]);
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $user = $this->applicant();
        $this->actingAs($user, 'web');

        $this->verify('012345')->assertStatus(419)->assertDontSee('012345');
        $this->resend()->assertStatus(419);
        $this->post(route('partner-email-verification.check.resend'))->assertStatus(419);

        $this->assertDatabaseCount('partner_email_challenges', 0);
        $this->assertCount(0, $this->transport()->messages());
        $this->assertNull($user->fresh()->email_verified_at);

        $this->withSession(['_token' => 'csrf-test-token'])
            ->post(route('partner-email-verification.check.resend'), ['_token' => 'csrf-test-token'])
            ->assertRedirectToRoute('partner-email-verification.check');
        $this->post(route('partner-email-verification.store'), [
            '_token' => 'csrf-test-token',
            'otp' => $this->lastCode(),
        ])->assertRedirectToRoute('dashboard');
    }

    public function test_unsupported_method_does_not_expose_request_body_in_debug_mode(): void
    {
        config(['app.debug' => true]);

        $this->put(route('partner-email-verification.store'), ['otp' => '012345'])
            ->assertMethodNotAllowed()->assertDontSee('012345')->assertHeader('Allow');
    }

    public function test_failed_delivery_preserves_application_and_recovers_with_a_new_code(): void
    {
        $this->freezeSecond();
        $this->useCodes('012345', '345678');
        Log::spy();
        Event::listen(MessageSending::class, static function (MessageSending $event): void {
            if (str_contains($event->message->getTextBody(), '012345')) {
                throw new RuntimeException('Transport error with raw content '.$event->message->getTextBody());
            }
        });

        $this->post(route('partner-applications.store'), $this->registrationFields())
            ->assertRedirectToRoute('partner-email-verification.check')
            ->assertSessionHas('partner_email_notice', PartnerEmailVerification::DELIVERY_FAILED);
        $this->get(route('partner-email-verification.check'))->assertOk()
            ->assertSeeText(PartnerEmailVerification::DELIVERY_FAILED)
            ->assertDontSeeText('Layanan email menerima kode verifikasi');

        Log::shouldHaveReceived('warning')->once()->with('Pengiriman kode verifikasi email mitra gagal.');
        Log::shouldNotHaveReceived('error');
        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('partner_applications', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertCount(0, $this->transport()->messages());
        $this->resend()->assertTooManyRequests();

        $this->travel(60)->seconds();
        $this->issue();
        $this->verify('012345')->assertSessionHasErrors('otp');
        $this->verify($this->lastCode())->assertRedirectToRoute('dashboard');
    }

    public function test_delivery_skips_a_challenge_superseded_while_the_mailer_is_resolving(): void
    {
        $this->freezeSecond();
        $this->useCodes('012345', '345678');
        $user = $this->applicant();
        $delayedTransport = new ArrayTransport;
        config(['mail.default' => 'delayed-otp', 'mail.mailers.delayed-otp.transport' => 'delayed-otp']);
        Mail::extend('delayed-otp', function () use ($user, $delayedTransport): ArrayTransport {
            $this->travel(60)->seconds();
            config(['mail.default' => 'array']);
            app(PartnerEmailVerification::class)->issue($user, '127.0.0.1', replace: true);

            return $delayedTransport;
        });

        $this->actingAs($user, 'web')->post(route('partner-email-verification.resend'))
            ->assertRedirectToRoute('partner-email-verification.show')
            ->assertSessionHas('partner_email_notice', PartnerEmailVerification::DELIVERY_FAILED);

        $this->assertCount(0, $delayedTransport->messages());
        $this->assertCount(1, $this->transport()->messages());
        $this->verify($this->lastCode())->assertRedirectToRoute('dashboard');
    }

    public function test_array_transport_is_refused_outside_the_testing_environment(): void
    {
        $user = $this->applicant();
        $this->app->instance('env', 'production');
        $this->actingAs($user, 'web')->withSession(['_token' => 'csrf-test-token']);

        $this->post(route('partner-email-verification.resend'), ['_token' => 'csrf-test-token'])
            ->assertRedirectToRoute('partner-email-verification.show')
            ->assertSessionHas('partner_email_notice', PartnerEmailVerification::DELIVERY_FAILED);

        $this->assertCount(0, $this->transport()->messages());
    }

    #[TestWith(['log'])]
    #[TestWith(['failover'])]
    public function test_log_and_failover_transports_are_refused_before_otp_can_be_logged(string $mailer): void
    {
        config(['mail.default' => $mailer, 'mail.mailers.failover.mailers' => ['log']]);
        $this->actingAs($this->applicant(), 'web');
        $mailAttempted = false;
        Event::listen(MessageSending::class, static function () use (&$mailAttempted): void {
            $mailAttempted = true;
        });

        $this->resend()->assertRedirectToRoute('partner-email-verification.show')
            ->assertSessionHas('partner_email_notice', PartnerEmailVerification::DELIVERY_FAILED);

        $this->assertFalse($mailAttempted);
    }

    public function test_challenge_storage_failure_during_consumption_rolls_back_verification_without_exposing_otp(): void
    {
        config(['app.debug' => true]);
        $user = $this->applicant();
        $this->actingAs($user, 'web');
        $this->issue();
        $code = $this->lastCode();
        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER reject_consume BEFORE DELETE ON partner_email_challenges
            BEGIN SELECT RAISE(ABORT, 'challenge write failed'); END;
            SQL);

        $this->verify($code)
            ->assertServiceUnavailable()->assertDontSee($code)->assertDontSee('challenge write failed');

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('partner_email_challenges', ['user_id' => $user->id]);
        DB::unprepared('DROP TRIGGER reject_consume');
        $this->verify($code)->assertRedirectToRoute('dashboard');
    }

    private function applicant(): User
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        PartnerApplication::factory()->for($user)->create();

        return $user;
    }

    /** @return array{name: string, email: string, password: string, password_confirmation: string, owner_whatsapp: string, business_name: string, category_id: int, business_address: string, terms_accepted: string, terms_version: string} */
    private function registrationFields(): array
    {
        config(['partner-registration.enabled' => true]);
        $category = Category::factory()->umkm()->create(['slug' => 'otp-test-umkm']);

        return [
            'name' => 'Pemilik Usaha',
            'email' => 'pemilik@example.test',
            'password' => 'kata sandi calonnya',
            'password_confirmation' => 'kata sandi calonnya',
            'owner_whatsapp' => '081234567890',
            'business_name' => 'Usaha Calon Mitra',
            'category_id' => $category->id,
            'business_address' => 'Alamat privat calon mitra',
            'terms_accepted' => '1',
            'terms_version' => 'otp-test-v1',
        ];
    }

    private function verify(string $code): TestResponse
    {
        return $this->post(route('partner-email-verification.store'), ['otp' => $code]);
    }

    private function resend(): TestResponse
    {
        return $this->post(route('partner-email-verification.resend'));
    }

    private function issue(): void
    {
        $this->resend()->assertRedirectToRoute('partner-email-verification.show')
            ->assertSessionHas('partner_email_notice', 'Kode verifikasi telah dikirim ke email akun Anda.');
    }

    private function transport(): ArrayTransport
    {
        return Mail::mailer('array')->getSymfonyTransport();
    }

    private function lastMail(): Email
    {
        return $this->transport()->messages()->last()->getOriginalMessage();
    }

    private function lastCode(): string
    {
        $this->assertSame(1, preg_match('/adalah ([0-9]{6})\./', $this->lastMail()->getTextBody(), $matches));

        return $matches[1];
    }

    private function useCodes(string ...$codes): void
    {
        $this->partialMock(PartnerEmailVerification::class)
            ->shouldAllowMockingProtectedMethods()
            ->shouldReceive('generateCode')->andReturn(...$codes);
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireCurrentSession;
use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array', 'app.url' => 'https://katalog.example.test']);
    }

    private function requestLink(string $email): void
    {
        $this->post(route('password.email'), ['email' => $email])
            ->assertRedirectToRoute('password.request')->assertSessionHas('recovery_requested', true)
            ->assertSessionMissingInput('email');
    }

    private function latestKey(User $user): string
    {
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('15 menit', $message->getTextBody());
        $this->assertSame(1, preg_match('~https://katalog\.example\.test/atur-ulang-kata-sandi#([0-9]+\.[a-f0-9]{64})~', $message->getTextBody(), $match));

        return $match[1];
    }

    private function fields(string $key, string $password = 'Uji-Pemulihan-123'): array
    {
        return ['reset_key' => $key, 'password' => $password, 'password_confirmation' => $password];
    }

    public function test_guest_forms_have_csrf_and_no_cache_and_admin_portal_stays_separate(): void
    {
        $this->get(route('admin.login'))->assertDontSeeText('Lupa Kata Sandi?');
        $this->get(route('password.request'))->assertOk()->assertSee('name="_token"', false)
            ->assertSeeText('Kirim Tautan Pemulihan');
        $this->get(route('password.reset'))->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('password-recovery.js')
            ->assertSee('name="_token"', false)->assertSee('autocomplete="new-password"', false);
        $this->post(route('password.email'), ['email' => 'invalid'])->assertSessionHasErrors('email');
        $this->actingAs(User::factory()->create())->get(route('password.request'))->assertRedirect();
    }

    #[TestWith(['user'])]
    #[TestWith(['mitra'])]
    public function test_link_changes_password_once_and_invalidates_previous_sessions(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'email' => 'nama@example.test'])->refresh();
        $remember = $user->getRememberToken();
        $revision = $user->session_revision;
        $this->requestLink(' NAMA@example.test ');
        $key = $this->latestKey($user);
        $this->assertNotSame(explode('.', $key)[1], DB::table('password_reset_tokens')->sole()->token);
        $this->get(route('password.reset'))->assertOk();
        $this->post(route('password.update'), $this->fields($key) + ['role' => 'admin'])
            ->assertRedirectToRoute('login')->assertSessionHas('password_changed', true);
        $this->assertGuest();
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $user->refresh();
        $this->assertSame($role, $user->role);
        $this->assertTrue(Hash::check('Uji-Pemulihan-123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertSame($revision + 1, $user->session_revision);
        $this->assertNotSame($remember, $user->getRememberToken());
        $this->post(route('password.update'), $this->fields($key, 'Tidak-Boleh-123'))
            ->assertRedirectToRoute('password.request')->assertSessionHasErrors('link');
        $this->assertTrue(Hash::check('Uji-Pemulihan-123', $user->refresh()->password));
        $this->actingAs($user)->withSession([RequireCurrentSession::KEY => $revision])
            ->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Uji-Pemulihan-123'])
            ->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_restricted_and_unknown_accounts_get_the_same_response_without_mail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $blocked = User::factory()->create(['role' => 'mitra', 'partner_suspended_at' => now()]);
        foreach ([$admin->email, $blocked->email, 'absent@example.test'] as $email) {
            $this->requestLink($email);
        }
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->post(route('password.update'), $this->fields($admin->id.'.'.Password::broker()->createToken($admin)))
            ->assertSessionHasErrors('link');
    }

    public function test_resend_throttling_replacement_and_expiry(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user->email);
        $old = $this->latestKey($user);
        $this->requestLink($user->email);
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->travel(61)->seconds();
        $this->requestLink($user->email);
        $new = $this->latestKey($user);
        $this->assertNotSame($old, $new);
        $this->post(route('password.update'), $this->fields($old))->assertSessionHasErrors('link');
        $this->travel(901)->seconds();
        $this->post(route('password.update'), $this->fields($new))->assertSessionHasErrors('link');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_a_bad_confirmation_does_not_consume_the_link_or_flash_secrets(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user->email);
        $key = $this->latestKey($user);
        $data = $this->fields($key);
        $data['password_confirmation'] = 'berbeda';
        $this->post(route('password.update'), $data)->assertUnprocessable()->assertSeeText('Konfirmasi kata sandi harus sama.')
            ->assertDontSee($data['password'])->assertSessionMissingInput('password')->assertSessionMissingInput('reset_key');
        $this->post(route('password.update'), $this->fields($key, 'pendek'))->assertUnprocessable();
        $this->post(route('password.update'), $this->fields($key))->assertRedirectToRoute('login');
    }

    public function test_link_cannot_be_used_for_another_user_or_after_suspension(): void
    {
        $user = User::factory()->create(['role' => 'mitra']);
        $other = User::factory()->create();
        $this->requestLink($user->email);
        $key = $this->latestKey($user);
        $forged = $other->id.'.'.explode('.', $key)[1];
        $this->post(route('password.update'), $this->fields($forged))->assertSessionHasErrors('link');
        $user->forceFill(['partner_suspended_at' => now()])->save();
        $this->post(route('password.update'), $this->fields($key))->assertSessionHasErrors('link');
        $this->assertTrue(Hash::check('password', $other->refresh()->password));
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_delivery_cancellation_removes_the_unusable_token(): void
    {
        Event::listen(MessageSending::class, static fn () => false);
        $this->requestLink(User::factory()->create()->email);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_password_change_in_settings_invalidates_a_pending_link(): void
    {
        $user = User::factory()->create(['role' => 'mitra']);
        $this->requestLink($user->email);
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->actingAs($user)->patch(route('mitra.settings.password'), [
            'current_password' => 'password', 'password' => 'Akun-Mitra-123', 'password_confirmation' => 'Akun-Mitra-123',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_request_limit_applies_to_different_addresses_on_the_same_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestLink("alamat{$i}@example.test");
        }

        $this->post(route('password.email'), ['email' => 'next@example.test'])->assertTooManyRequests();
    }

    public function test_disabled_mail_does_not_generate_or_log_a_reset_link(): void
    {
        config(['mail.default' => 'log']);
        $this->requestLink(User::factory()->create()->email);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_no_account_approval_or_email_verification_happens_on_recovery(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $this->requestLink($user->email);
        $this->post(route('password.update'), $this->fields($this->latestKey($user)))->assertRedirectToRoute('login');
        $this->assertSame('user', $user->refresh()->role);
        $this->assertNull($user->email_verified_at);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_public_navigation_offers_login_and_legacy_auth_forms_keep_csrf(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('login'))->assertDontSee(route('register'));
        $this->get(route('login'))->assertOk()->assertSee('autocomplete="current-password"', false)->assertSee('name="_token"', false);
        $this->get(route('register'))->assertOk()->assertSee('name="password_confirmation"', false)->assertSee('name="_token"', false);
    }

    public function test_correct_credentials_rotate_the_session_and_can_remember_the_user(): void
    {
        $user = User::factory()->create(['email' => 'anggota@example.test']);
        $this->withSession(['_token' => 'before-login']);
        $before = session()->getId();

        $this->post(route('login.store'), [
            'email' => ' Anggota@Example.test ', 'password' => 'password', 'remember' => '1',
        ])->assertRedirectToRoute('dashboard')->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($before, session()->getId());
        $this->assertNotSame('before-login', session()->token());
    }

    #[TestWith(['anggota@example.test'])]
    #[TestWith(['unknown@example.test'])]
    public function test_login_errors_do_not_reveal_whether_the_email_exists(string $email): void
    {
        User::factory()->create(['email' => 'anggota@example.test']);

        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
            ->assertSessionMissingInput('password');

        $this->assertGuest('web');
    }

    public function test_login_validates_fields_before_authentication(): void
    {
        $this->post(route('login.store'), ['email' => 'invalid', 'remember' => 'maybe'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors(['email', 'password', 'remember']);

        $this->assertGuest('web');
    }

    public function test_login_limits_attempts_for_normalized_email_and_ip_until_the_window_expires(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['email' => 'anggota@example.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.store'), ['email' => 'ANGGOTA@example.test', 'password' => 'incorrect'])
                ->assertUnprocessable();
        }

        $credentials = ['email' => $user->email, 'password' => 'password'];
        $this->postJson(route('login.store'), $credentials)->assertTooManyRequests()
            ->assertJsonPath('errors.email.0', 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 detik.');
        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('login')
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->travel(61)->seconds();
        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user, 'web');
    }

    #[TestWith([[]])]
    #[TestWith([['role' => 'admin']])]
    #[TestWith([['role' => 'mitra']])]
    public function test_public_registration_hashes_the_password_and_always_sets_user_role(array $extra): void
    {
        $plainPassword = 'kata sandi aman untuk tes';
        $this->withSession(['_token' => 'before-register']);
        $before = session()->getId();

        $this->post(route('register.store'), [
            'name' => '<b>Nama anggota</b>', 'email' => 'ANGGOTA@example.test',
            'password' => $plainPassword, 'password_confirmation' => $plainPassword,
        ] + $extra)->assertRedirectToRoute('dashboard');

        $user = User::query()->where('email', 'anggota@example.test')->sole();
        $this->assertSame('user', $user->role);
        $this->assertNotSame($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($before, session()->getId());
        $this->get(route('account'))->assertOk()->assertSee($user->name)->assertDontSee($user->name, false);
    }

    public function test_invalid_registration_does_not_create_an_account_or_flash_passwords(): void
    {
        $this->post(route('register.store'), [
            'email' => 'invalid', 'password' => 'pendek', 'password_confirmation' => 'lain',
        ])->assertRedirectToRoute('register')->assertSessionHasErrors(['name', 'email', 'password'])
            ->assertSessionMissingInput('password')->assertSessionMissingInput('password_confirmation');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest('web');
    }

    public function test_registration_validates_confirmation_and_bcrypt_byte_length(): void
    {
        $valid = ['name' => 'Anggota', 'email' => 'anggota@example.test', 'password' => 'kata sandi aman untuk tes'];
        $this->postJson(route('register.store'), $valid + ['password_confirmation' => 'berbeda'])
            ->assertUnprocessable()->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi harus sama.');

        $longPassword = str_repeat('é', 37);
        $this->postJson(route('register.store'), array_replace($valid, ['password' => $longPassword, 'password_confirmation' => $longPassword]))
            ->assertUnprocessable()->assertJsonPath('errors.password.0', 'Kata sandi maksimal 72 byte dan harus berisi karakter yang valid.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_duplicate_normalized_email(): void
    {
        $existing = User::factory()->create(['email' => 'anggota@example.test']);

        $this->post(route('register.store'), [
            'name' => 'Nama berbeda', 'email' => 'ANGGOTA@example.test',
            'password' => 'kata sandi aman untuk tes', 'password_confirmation' => 'kata sandi aman untuk tes',
        ])->assertRedirectToRoute('register')->assertSessionHasErrors(['email' => 'Alamat email ini sudah terdaftar.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($existing->name, $existing->fresh()->name);
        $this->assertGuest('web');
    }

    public function test_logout_requires_post_and_a_valid_csrf_token_and_invalidates_the_session(): void
    {
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $user = User::factory()->create();
        $this->actingAs($user, 'web')->withSession(['_token' => 'before-logout', 'private' => 'session value']);
        $before = session()->getId();

        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->post(route('logout'))->assertStatus(419);
        $this->assertAuthenticatedAs($user, 'web');

        $this->post(route('logout'), ['_token' => 'before-logout'])
            ->assertRedirectToRoute('home')->assertSessionMissing('private');
        $this->assertGuest('web');
        $this->assertNotSame($before, session()->getId());
        $this->assertNotSame('before-logout', session()->token());
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
    }
}

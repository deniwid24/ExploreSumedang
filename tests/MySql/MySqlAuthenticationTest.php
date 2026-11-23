<?php

namespace Tests\MySql;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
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
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PromoteAdminTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_invalid_email_and_unknown_account_are_rejected(): void
    {
        $this->artisan('app:promote-admin', ['email' => 'invalid'])->assertExitCode(2);
        $this->artisan('app:promote-admin', ['email' => 'unknown@example.test'])->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_promotion_requires_interactive_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'anggota@example.test']);

        $this->artisan('app:promote-admin', ['email' => $user->email, '--no-interaction' => true])
            ->assertFailed();

        $question = 'Promosikan anggota@example.test dari user menjadi admin pada database :memory:?';
        $this->artisan('app:promote-admin', ['email' => $user->email])->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertSame('user', $user->fresh()->role);

        $this->artisan('app:promote-admin', ['email' => $user->email])->expectsConfirmation($question, 'yes')->assertSuccessful();
        $this->assertSame('admin', $user->fresh()->role);
        $this->assertSame($user->password, $user->fresh()->password);
    }
}

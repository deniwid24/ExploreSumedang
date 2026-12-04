<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['dashboard', 'login'])]
    #[TestWith(['admin.dashboard', 'admin.login'])]
    #[TestWith(['mitra.dashboard', 'login'])]
    #[TestWith(['account', 'login'])]
    public function test_guest_is_redirected_to_login_for_protected_pages(string $route, string $portal): void
    {
        $this->get(route($route))->assertRedirectToRoute($portal);
    }

    #[TestWith(['admin', 'admin.dashboard', 'Dashboard admin', ['mitra.dashboard']])]
    #[TestWith(['mitra', 'mitra.dashboard', 'Dashboard Mitra', ['admin.dashboard']])]
    #[TestWith(['user', 'account', 'Akun saya', ['admin.dashboard', 'mitra.dashboard']])]
    public function test_role_can_open_only_its_own_dashboard(string $role, string $page, string $heading, array $forbidden): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user, 'web');

        $this->get(route('login'))->assertRedirectToRoute('dashboard');
        $this->get(route('register'))->assertRedirectToRoute('dashboard');
        $this->get(route('dashboard'))->assertRedirectToRoute($page);
        $this->get(route($page))->assertOk()->assertSee($heading)->assertSee($user->name)->assertSee('Keluar');
        $account = $this->get(route('account'))->assertOk()->assertSeeText($user->email);
        if ($role !== 'user') {
            $account->assertSeeHtml('href="'.route($page).'"');
        }

        foreach ($forbidden as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }
}

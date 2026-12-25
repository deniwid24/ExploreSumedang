<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAdminSeeder extends Seeder
{
    private const EMAIL = 'admin.demo@exploresumedang.test';

    private const PASSWORD = 'AdminExplore123!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        User::query()->firstOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'Admin Demo',
                'email_verified_at' => now(),
                'password' => Hash::make(self::PASSWORD),
                'role' => 'admin',
                'partner_suspended_at' => null,
                'partner_suspension_reason' => null,
                'partner_suspended_by' => null,
                'session_revision' => 0,
            ],
        );
    }
}

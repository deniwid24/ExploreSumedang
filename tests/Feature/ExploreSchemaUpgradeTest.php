<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExploreSchemaUpgradeTest extends TestCase
{
    public function test_additive_migrations_preserve_legacy_accounts_and_student_data(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->beforeApplicationDestroyed(function (): void {
            DB::disconnect();
        });
        $legacyMigrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
            'database/migrations/2026_11_16_000001_create_mahasiswa_table.php',
        ];
        $this->artisan('migrate', ['--path' => $legacyMigrations, '--no-interaction' => true])->assertSuccessful();
        $account = User::factory()->create();
        $originalAccount = DB::table('users')->where('id', $account->id)->first();
        $student = [
            'nim' => '20260001', 'nama' => 'Mahasiswa Lama', 'email' => 'legacy@example.com',
            'program_studi' => 'Informatika', 'angkatan' => 2026, 'status' => 'Aktif',
            'telepon' => '081234567890', 'alamat' => 'Sumedang',
            'created_at' => '2026-11-17 08:00:00', 'updated_at' => '2026-11-17 08:00:00',
        ];
        $studentId = DB::table('mahasiswa')->insertGetId($student);

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

        $upgradedAccount = DB::table('users')->where('id', $account->id)->first();
        $this->assertSame('user', $upgradedAccount->role);
        foreach ((array) $originalAccount as $column => $value) {
            $this->assertSame($value, $upgradedAccount->{$column});
        }
        $this->assertSame(array_merge(['id' => $studentId], $student), (array) DB::table('mahasiswa')->where('id', $studentId)->first());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('mahasiswa')->count());
    }
}

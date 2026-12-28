<?php

namespace Tests\Feature;

use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\VisitorComplaint;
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

    public function test_v311_migrations_preserve_existing_product_and_encrypted_complaint_data(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->beforeApplicationDestroyed(function (): void {
            DB::disconnect();
        });
        $baseline = collect(glob(database_path('migrations/*.php')))
            ->reject(fn (string $path): bool => str_starts_with(basename($path), '2026_12_27_'))
            ->map(fn (string $path): string => 'database/migrations/'.basename($path))
            ->values()->all();
        $this->assertCount(20, $baseline);
        $this->artisan('migrate', ['--path' => $baseline, '--no-interaction' => true])->assertSuccessful();
        $business = Umkm::factory()->create();
        $product = UmkmProduct::factory()->for($business)->create(['status' => 'published']);
        $complaint = VisitorComplaint::query()->create([
            'full_name' => 'Pengunjung contoh QA',
            'contact' => 'legacy@example.test',
            'category' => 'saran',
            'subject' => 'Subjek sebelum pembaruan',
            'message' => 'Pesan yang sudah ada sebelum V3.1.1.',
        ]);
        $productBefore = (array) DB::table('umkm_products')->where('id', $product->id)->first();
        $complaintBefore = (array) DB::table('visitor_complaints')->where('id', $complaint->id)->first();

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
        $this->assertDatabaseCount('migrations', 23);
        $this->assertDatabaseCount('site_contacts', 0);
        $this->assertDatabaseCount('visitor_complaints', 1);
        $this->assertDatabaseCount('umkm_products', 1);

        $productAfter = (array) DB::table('umkm_products')->where('id', $product->id)->first();
        $complaintAfter = (array) DB::table('visitor_complaints')->where('id', $complaint->id)->first();
        $this->assertNull($productAfter['deleted_at']);
        $this->assertSame('legacy', $complaintAfter['source']);
        $this->assertSame('new', $complaintAfter['status']);
        unset($productAfter['deleted_at'], $complaintAfter['source'], $complaintAfter['status']);
        $this->assertSame($productBefore, $productAfter);
        $this->assertSame($complaintBefore, $complaintAfter);
        $this->assertSame('Pesan yang sudah ada sebelum V3.1.1.', $complaint->fresh()->message);
    }
}

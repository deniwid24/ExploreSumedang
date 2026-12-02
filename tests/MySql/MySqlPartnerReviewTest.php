<?php

namespace Tests\MySql;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\MySqlTestCase;
use Tests\Support\MySqlTestingGuard;

class MySqlPartnerReviewTest extends MySqlTestCase
{
    public function test_concurrent_approvals_use_one_owner_draft_and_one_decision(): void
    {
        $connection = DB::connection('mysql_testing');
        MySqlTestingGuard::assertIdentity($connection);
        $this->artisan('migrate', ['--database' => 'mysql_testing', '--no-interaction' => true])->assertSuccessful();

        $category = Category::factory()->umkm()->create(['slug' => 'qa-race-'.Str::lower(Str::random(16))]);
        $applicant = User::factory()->create();
        $firstAdmin = User::factory()->create(['role' => 'admin']);
        $secondAdmin = User::factory()->create(['role' => 'admin']);
        $application = PartnerApplication::factory()->for($applicant)->for($category)->create(['terms_version' => 'qa-race']);
        $readyFiles = [];
        $processes = [];

        try {
            foreach ([$firstAdmin, $secondAdmin] as $admin) {
                $ready = tempnam(sys_get_temp_dir(), 'es-review-');
                $this->assertIsString($ready);
                $readyFiles[] = $ready;
                $processes[] = $this->worker($application, $admin, $category, $ready);
            }
            $connection->beginTransaction();
            User::query()->lockForUpdate()->findOrFail($applicant->id);
            foreach ($processes as $process) {
                $process->start();
            }
            $deadline = microtime(true) + 12;
            foreach ($readyFiles as $index => $ready) {
                while (file_get_contents($ready) !== 'ready' && $processes[$index]->isRunning() && microtime(true) < $deadline) {
                    usleep(20_000);
                }
                $this->assertSame('ready', file_get_contents($ready), 'The isolated worker did not reach the row lock.');
                $this->assertTrue($processes[$index]->isRunning());
            }
            $connection->commit();

            $results = [];
            foreach ($processes as $process) {
                $this->assertSame(0, $process->wait(), 'The isolated approval worker failed.');
                $results[] = trim($process->getOutput());
            }

            $this->assertEqualsCanonicalizing(['approved', 'already-decided'], $results);
            $application->refresh();
            $business = Umkm::query()->where('owner_id', $applicant->id)->sole();
            $this->assertSame('approved', $application->status);
            $this->assertSame($business->id, $application->approved_umkm_id);
            $this->assertSame('draft', $business->status);
            $this->assertSame('mitra', $applicant->fresh()->role);
            $this->assertSame(1, $applicant->fresh()->session_revision);
            $this->assertContains($application->reviewed_by, [$firstAdmin->id, $secondAdmin->id]);

            $this->actingAs($firstAdmin)->get(route('admin.reports.index', ['category' => $category->id]))
                ->assertOk()->assertViewHas('report', fn (array $report): bool => $report['sections']['UMKM']['Draf'] === 1
                    && $report['sections']['Pengajuan mitra']['Disetujui'] === 1);
            $this->get(route('admin.bino.index'))->assertOk();
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack(0);
            }
            foreach ($processes as $process) {
                $process->stop(0);
            }
            foreach ($readyFiles as $ready) {
                unlink($ready);
            }
            MySqlTestingGuard::assertIdentity($connection);
            $application->delete();
            Umkm::query()->withTrashed()->where('owner_id', $applicant->id)->forceDelete();
            User::query()->whereKey([$applicant->id, $firstAdmin->id, $secondAdmin->id])->delete();
            $category->delete();
            $connection->disconnect();
        }
    }

    private function worker(PartnerApplication $application, User $reviewer, Category $category, string $readyFile): Process
    {
        $code = <<<'PHP'
            require getcwd().'/vendor/autoload.php';
            try {
                $test = new class('worker') extends Tests\MySqlTestCase {};
                $app = $test->createApplication();
                $app['config']->set('partner-registration.category_slugs.umkm', [$argv[3]]);
                $actor = App\Models\User::query()->findOrFail($argv[2]);
                file_put_contents($argv[4], 'ready');
                $app->make(App\Http\PartnerReview::class)->decide($actor, $argv[1], 'approve', [
                    'reason' => 'Pemeriksaan paralel QA',
                    'district' => 'Cimalaka',
                    'public_address' => 'Jalan QA',
                ]);
                echo "approved\n";
            } catch (Illuminate\Validation\ValidationException $exception) {
                if (array_key_exists('decision', $exception->errors())) {
                    echo "already-decided\n";
                    exit(0);
                }
                exit(1);
            } catch (Throwable) {
                exit(1);
            }
            PHP;

        return new Process([
            PHP_BINARY, '-r', $code, (string) $application->id, (string) $reviewer->id, $category->slug, $readyFile,
        ], base_path(), timeout: 20);
    }
}

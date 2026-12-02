<?php

namespace Tests\MySql;

use App\Models\Destination;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\MySqlTestCase;
use Tests\Support\MySqlTestingGuard;

class MySqlVisitorReviewTest extends MySqlTestCase
{
    public function test_guarded_mysql_moderation_serializes_competing_decisions(): void
    {
        $connection = DB::connection('mysql_testing');
        MySqlTestingGuard::assertIdentity($connection);
        $this->artisan('migrate', ['--database' => 'mysql_testing', '--no-interaction' => true])->assertSuccessful();

        $target = Destination::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $record = VisitorReview::factory()->for($target)->create(['rating' => 2]);
        $approver = User::factory()->create(['role' => 'admin']);
        $rejector = User::factory()->create(['role' => 'admin']);
        $processes = [];
        $ready = [];

        try {
            $connection->beginTransaction();
            VisitorReview::query()->lockForUpdate()->findOrFail($record->id);
            foreach (['approve' => $approver, 'reject' => $rejector] as $decision => $admin) {
                $file = tempnam(sys_get_temp_dir(), 'es-public-review-');
                $this->assertIsString($file);
                $ready[$decision] = $file;
                $processes[$decision] = $this->worker($record, $admin, $decision, $file);
                $processes[$decision]->start();
            }
            $deadline = microtime(true) + 12;
            foreach ($processes as $decision => $process) {
                while (file_get_contents($ready[$decision]) !== 'ready' && $process->isRunning() && microtime(true) < $deadline) {
                    usleep(20_000);
                }
                $this->assertSame('ready', file_get_contents($ready[$decision]));
                $this->assertTrue($process->isRunning());
            }
            $connection->commit();

            $results = [];
            foreach ($processes as $decision => $process) {
                $this->assertSame(0, $process->wait(), 'Isolated moderation worker failed. '.$process->getErrorOutput());
                $results[$decision] = trim($process->getOutput());
            }

            $this->assertEqualsCanonicalizing(['302', '409'], array_values($results));
            $record->refresh();
            $approved = $results['approve'] === '302';
            $this->assertSame($approved ? 'approved' : 'rejected', $record->status);
            $this->assertSame(($approved ? $approver : $rejector)->id, $record->reviewed_by);
            $this->assertStringEndsWith($approved ? 'Keputusan approve.' : 'Keputusan reject.', $record->decision_reason);
            $this->assertSame($approved ? 1 : 0, $target->approvedReviews()->count());
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack(0);
            }
            foreach ($processes as $process) {
                $process->stop(0);
            }
            foreach ($ready as $file) {
                unlink($file);
            }
            MySqlTestingGuard::assertIdentity($connection);
            $record->delete();
            $category = $target->category;
            $target->forceDelete();
            $category->delete();
            $approver->delete();
            $rejector->delete();
            $connection->disconnect();
        }
    }

    private function worker(VisitorReview $review, User $admin, string $decision, string $readyFile): Process
    {
        $code = <<<'PHP'
            require getcwd().'/vendor/autoload.php';
            try {
                $test = new class('worker') extends Tests\MySqlTestCase {};
                $app = $test->createApplication();
                $actor = App\Models\User::query()->findOrFail($argv[2]);
                $app['auth']->guard('web')->setUser($actor);
                $request = Illuminate\Http\Request::create(route('admin.reviews.decide', [$argv[1], $argv[3]]), 'POST', [
                    'decision_reason' => 'Keputusan '.$argv[3].'.',
                    'rejection_basis' => 'spam',
                ], server: ['HTTP_ACCEPT' => 'application/json']);
                file_put_contents($argv[4], 'ready');
                echo $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request)->getStatusCode();
            } catch (Throwable $exception) {
                fwrite(STDERR, $exception::class.' '.basename($exception->getFile()).':'.$exception->getLine());
                exit(1);
            }
            PHP;

        return new Process([PHP_BINARY, '-r', $code, (string) $review->id, (string) $admin->id, $decision, $readyFile], base_path(), timeout: 20);
    }
}

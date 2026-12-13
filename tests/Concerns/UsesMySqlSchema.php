<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlTestingGuard;

trait UsesMySqlSchema
{
    protected static bool $mysqlSchemaMigrated = false;

    protected function checkConstraintErrorCode(): int
    {
        return DB::connection('mysql_testing')->isMaria() ? 4025 : 3819;
    }

    protected function setUpUsesMySqlSchema(): void
    {
        $connection = DB::connection('mysql_testing');
        MySqlTestingGuard::assertIdentity($connection);

        if (! static::$mysqlSchemaMigrated) {
            $this->artisan('migrate', ['--database' => 'mysql_testing', '--no-interaction' => true])->assertSuccessful();
            static::$mysqlSchemaMigrated = true;
        }

        MySqlTestingGuard::assertIdentity($connection);
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(function () use ($connection): void {
            MySqlTestingGuard::assertIdentity($connection);

            if ($connection->transactionLevel() > 0) {
                $connection->rollBack(0);
            }

            $connection->disconnect();
        });
    }
}

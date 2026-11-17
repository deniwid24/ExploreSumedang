<?php

namespace Tests\MySql;

use Illuminate\Support\Facades\DB;
use Tests\MySqlTestCase;
use Tests\Support\MySqlTestingGuard;

class MySqlConnectionTest extends MySqlTestCase
{
    public function test_connection_uses_only_the_expected_testing_database_and_account(): void
    {
        $connection = DB::connection('mysql_testing');
        $identity = MySqlTestingGuard::assertIdentity($connection);

        $this->assertSame('exploresumedang_test', $identity['database_name']);
        $this->assertSame('exploresumedang_test_user@127.0.0.1', $identity['account_name']);
        $this->assertSame(['mysql_testing'], array_keys(config('database.connections')));
        $connection->disconnect();
    }
}

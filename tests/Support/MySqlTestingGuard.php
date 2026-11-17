<?php

namespace Tests\Support;

use Illuminate\Database\Connection;
use PDO;
use PDOException;
use RuntimeException;

final class MySqlTestingGuard
{
    public const DATABASE = 'exploresumedang_test';

    public const USERNAME = 'exploresumedang_test_user';

    public const ACCOUNT = 'exploresumedang_test_user@127.0.0.1';

    /** @return array{database_name: string, account_name: string} */
    public static function assertIdentity(Connection $connection): array
    {
        if ($connection->getDriverName() !== 'mysql'
            || $connection->getDatabaseName() !== self::DATABASE
            || $connection->getConfig('username') !== self::USERNAME
            || $connection->getConfig('host') !== '127.0.0.1') {
            throw new RuntimeException('Unsafe MySQL testing connection; operation refused.');
        }

        try {
            $identity = $connection->getPdo()->query(
                'SELECT DATABASE() AS database_name, CURRENT_USER() AS account_name'
            )->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);

            throw new RuntimeException('MySQL testing identity could not be verified; driver code '.$code.'. No database operation is authorized.');
        }

        if (! $identity || $identity['database_name'] !== self::DATABASE || $identity['account_name'] !== self::ACCOUNT) {
            throw new RuntimeException('MySQL testing DATABASE()/CURRENT_USER() mismatch; operation refused.');
        }

        return $identity;
    }

    public static function protect(Connection $connection): void
    {
        $connection->setReconnector(function (): never {
            throw new RuntimeException('MySQL testing connection lost; automatic reconnect is disabled.');
        });

        self::assertIdentity($connection);

        $connection->beforeExecuting(function (string $query, array $bindings, Connection $active): void {
            self::assertIdentity($active);

            if (preg_match('/\bexploresumedang\b/i', $query)
                || preg_match('/^\s*(?:use\b|(?:create|drop|alter)\s+database\b|truncate\b|grant\b|revoke\b|set\s+global\b)/i', $query)) {
                throw new RuntimeException('SQL outside the permitted testing schema workflow was refused.');
            }
        });
    }
}

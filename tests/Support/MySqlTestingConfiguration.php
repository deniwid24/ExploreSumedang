<?php

namespace Tests\Support;

use Dotenv\Dotenv;
use PDO;
use RuntimeException;
use Throwable;

final class MySqlTestingConfiguration
{
    /** @return array<string, mixed> */
    public static function load(string $basePath): array
    {
        if (getenv('EXPLORESUMEDANG_MYSQL_TESTS') !== '1'
            && ($_ENV['EXPLORESUMEDANG_MYSQL_TESTS'] ?? null) !== '1') {
            throw new RuntimeException('Use phpunit.mysql.xml for the MySQL integration suite.');
        }

        if (! is_file($basePath.'/.env.mysql-testing')) {
            throw new RuntimeException('Create the ignored local .env.mysql-testing file before MySQL testing.');
        }

        try {
            $values = Dotenv::createArrayBacked($basePath, '.env.mysql-testing')->load();
        } catch (Throwable) {
            throw new RuntimeException('The local .env.mysql-testing file is invalid; inspect it privately in your editor.');
        }

        $expected = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql_testing',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => MySqlTestingGuard::DATABASE,
            'DB_USERNAME' => MySqlTestingGuard::USERNAME,
        ];

        foreach ($expected as $key => $value) {
            if (($values[$key] ?? null) !== $value) {
                throw new RuntimeException('Unsafe local MySQL testing setting: '.$key.'. No connection was attempted.');
            }
        }

        if (! isset($values['DB_PASSWORD']) || $values['DB_PASSWORD'] === '') {
            throw new RuntimeException('Fill DB_PASSWORD locally in .env.mysql-testing before testing. No connection was attempted.');
        }

        if (! empty($values['DB_URL']) || ! empty($values['DB_SOCKET'])) {
            throw new RuntimeException('MySQL testing does not allow URL or socket overrides.');
        }

        return [
            'driver' => 'mysql',
            'host' => $values['DB_HOST'],
            'port' => $values['DB_PORT'],
            'database' => $values['DB_DATABASE'],
            'username' => $values['DB_USERNAME'],
            'password' => $values['DB_PASSWORD'],
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
            'options' => [PDO::ATTR_TIMEOUT => 5],
        ];
    }
}

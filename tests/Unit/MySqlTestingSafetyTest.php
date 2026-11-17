<?php

namespace Tests\Unit;

use Illuminate\Database\MySqlConnection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\MySqlTestingConfiguration;
use Tests\Support\MySqlTestingGuard;

class MySqlTestingSafetyTest extends TestCase
{
    private string $directory;

    private string|false $originalFlag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalFlag = getenv('EXPLORESUMEDANG_MYSQL_TESTS');
        putenv('EXPLORESUMEDANG_MYSQL_TESTS=1');
        $this->directory = sys_get_temp_dir().'/exploresumedang-mysql-config-'.bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        $file = $this->directory.'/.env.mysql-testing';

        if (is_file($file)) {
            unlink($file);
        }

        rmdir($this->directory);
        putenv($this->originalFlag === false ? 'EXPLORESUMEDANG_MYSQL_TESTS' : 'EXPLORESUMEDANG_MYSQL_TESTS='.$this->originalFlag);
        parent::tearDown();
    }

    public function test_local_testing_configuration_has_no_primary_connection_or_url_fallback(): void
    {
        $this->writeConfiguration();

        $configuration = MySqlTestingConfiguration::load($this->directory);

        $this->assertSame('exploresumedang_test', $configuration['database']);
        $this->assertSame('exploresumedang_test_user', $configuration['username']);
        $this->assertSame('127.0.0.1', $configuration['host']);
        $this->assertArrayNotHasKey('url', $configuration);
        $this->assertArrayNotHasKey('read', $configuration);
        $this->assertArrayNotHasKey('write', $configuration);
    }

    #[DataProvider('unsafeConfiguration')]
    public function test_unsafe_or_incomplete_configuration_is_rejected_without_connecting(array $overrides): void
    {
        $this->writeConfiguration($overrides);

        $this->expectException(RuntimeException::class);

        MySqlTestingConfiguration::load($this->directory);
    }

    public static function unsafeConfiguration(): array
    {
        return [
            'primary database' => [['DB_DATABASE' => 'exploresumedang']],
            'other account' => [['DB_USERNAME' => 'root']],
            'other host' => [['DB_HOST' => 'localhost']],
            'other port' => [['DB_PORT' => '3307']],
            'other driver' => [['DB_CONNECTION' => 'mysql']],
            'production environment' => [['APP_ENV' => 'production']],
            'empty password' => [['DB_PASSWORD' => '']],
            'URL override' => [['DB_URL' => 'mysql://invalid.example/other']],
            'socket override' => [['DB_SOCKET' => '/tmp/other.sock']],
        ];
    }

    public function test_missing_local_credential_file_is_rejected_without_connecting(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Create the ignored local');

        MySqlTestingConfiguration::load($this->directory);
    }

    public function test_wrong_database_is_rejected_before_pdo_is_accessed(): void
    {
        $connection = new MySqlConnection(null, 'exploresumedang', '', [
            'driver' => 'mysql', 'username' => 'exploresumedang_test_user', 'host' => '127.0.0.1',
        ]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unsafe MySQL testing connection');

        MySqlTestingGuard::assertIdentity($connection);
    }

    /** @param array<string, string> $overrides */
    private function writeConfiguration(array $overrides = []): void
    {
        $settings = array_replace([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql_testing',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'exploresumedang_test',
            'DB_USERNAME' => 'exploresumedang_test_user',
            'DB_PASSWORD' => 'dummy-fixture-value',
        ], $overrides);
        $lines = [];

        foreach ($settings as $key => $value) {
            $lines[] = $key.'="'.$value.'"';
        }

        file_put_contents($this->directory.'/.env.mysql-testing', implode(PHP_EOL, $lines));
    }
}

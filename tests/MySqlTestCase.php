<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Support\MySqlTestingConfiguration;
use Tests\Support\MySqlTestingGuard;

abstract class MySqlTestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $basePath = Application::inferBasePath();
        $connection = MySqlTestingConfiguration::load($basePath);
        $app = require $basePath.'/bootstrap/app.php';
        $app->loadEnvironmentFrom('.env.mysql-testing');
        $this->traitsUsedByTest = class_uses_recursive(static::class);

        $app->resolving('db', function (DatabaseManager $manager): void {
            MySqlTestingGuard::protect($manager->connection('mysql_testing'));
        });

        $app->beforeBootstrapping(LoadEnvironmentVariables::class, function (Application $app): void {
            if ($app->configurationIsCached() || is_file($app->basePath('.env.mysql-testing.testing'))) {
                throw new RuntimeException('Cached or alternate environment configuration is not permitted for MySQL testing.');
            }
        });

        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app) use ($connection): void {
            $app['config']->set([
                'app.env' => 'testing',
                'app.key' => 'base64:'.base64_encode(str_repeat('t', 32)),
                'database.default' => 'mysql_testing',
                'database.connections' => ['mysql_testing' => $connection],
                'cache.default' => 'array',
                'session.driver' => 'array',
                'queue.default' => 'sync',
                'mail.default' => 'array',
            ]);
        });

        $app->afterBootstrapping(RegisterProviders::class, function (Application $app): void {
            MySqlTestingGuard::assertIdentity($app['db']->connection('mysql_testing'));
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}

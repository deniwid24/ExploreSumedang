<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $this->traitsUsedByTest = class_uses_recursive(static::class);

        $app->beforeBootstrapping(LoadConfiguration::class, function (Application $app): void {
            if ($app->configurationIsCached()) {
                throw new RuntimeException('Tests refuse cached application configuration to protect the application database.');
            }
        });

        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];

            if ($config->get('app.env') !== 'testing'
                || $config->get('database.default') !== 'sqlite'
                || $config->get('database.connections.sqlite.database') !== ':memory:'
                || ! empty($config->get('database.connections.sqlite.url'))
                || $config->get('cache.default') !== 'array'
                || $config->get('session.driver') !== 'array'
                || $config->get('queue.default') !== 'sync') {
                throw new RuntimeException('Tests require isolated SQLite :memory: with array cache/session and synchronous queues.');
            }
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}

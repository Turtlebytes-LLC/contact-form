<?php

declare(strict_types=1);

namespace TurtleBytes\ContactForm\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use TurtleBytes\ContactForm\ContactFormServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        unset($app);

        return [ContactFormServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        unset($app);

        return [
            'ContactForm' => \TurtleBytes\ContactForm\Facades\ContactForm::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }
}

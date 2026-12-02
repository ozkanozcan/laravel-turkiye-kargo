<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use OzkanOzcan\LaravelTurkiyeKargo\KargoServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [KargoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }
}

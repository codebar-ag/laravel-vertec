<?php

namespace CodebarAg\Vertec\Tests;

use CodebarAg\Vertec\VertecServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Config;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [
            VertecServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        $app['config']->set('vertec.url', 'https://vertec.test');
        $app['config']->set('vertec.api_token', 'fake-token');
    }
}

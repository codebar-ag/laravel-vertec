<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Tests;

use CodebarAg\Vertec\Tests\Concerns\ReadsVertecCredentials;
use CodebarAg\Vertec\VertecServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Config;

class TestCase extends Orchestra
{
    use ReadsVertecCredentials;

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
        // RECORD_FIXTURES=true: a fixture that does not exist yet is recorded from the real Vertec instance.
        $record = filter_var(getenv('RECORD_FIXTURES') ?: false, FILTER_VALIDATE_BOOLEAN);

        $app['config']->set('vertec.url', $record ? $this->resolveEnvValue('VERTEC_URL') : 'https://vertec.test');
        $app['config']->set('vertec.language', 'en');
        $app['config']->set('vertec.api_token', $record ? $this->resolveEnvValue('VERTEC_API_TOKEN') : 'fake-token');
    }
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Tests\Live;

use CodebarAg\Vertec\Tests\Concerns\ReadsVertecCredentials;
use CodebarAg\Vertec\VertecServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Config;
use Saloon\Http\Faking\MockClient;

class TestCase extends Orchestra
{
    use ReadsVertecCredentials;

    protected function setUp(): void
    {
        parent::setUp();

        MockClient::destroyGlobal();
        Config::allowStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [
            VertecServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        $app['config']->set('vertec.url', $this->resolveEnvValue('VERTEC_URL'));
        $app['config']->set('vertec.api_token', $this->resolveEnvValue('VERTEC_API_TOKEN'));
    }
}

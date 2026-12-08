<?php

namespace CodebarAg\Vertec\Tests\Live;

use CodebarAg\Vertec\VertecServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Config;
use Saloon\Http\Faking\MockClient;

class TestCase extends Orchestra
{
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

    private function resolveEnvValue(string $key): string
    {
        $value = env($key);
        if (is_string($value) && $value !== '') {
            return $value;
        }

        $envFile = realpath(__DIR__.'/../../.env.testing');
        if ($envFile && is_readable($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (str_starts_with(trim($line), '#') || ! str_contains($line, '=')) {
                    continue;
                }
                [$envKey, $envValue] = explode('=', $line, 2);
                if (trim($envKey) === $key) {
                    return trim($envValue, " \t\n\r\0\x0B\"'");
                }
            }
        }

        return '';
    }
}

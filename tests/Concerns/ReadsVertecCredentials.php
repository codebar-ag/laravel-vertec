<?php

namespace CodebarAg\Vertec\Tests\Concerns;

trait ReadsVertecCredentials
{
    /**
     * Reads a value from the environment or, when it is not set there, from the .env.testing file.
     */
    protected function resolveEnvValue(string $key): string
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

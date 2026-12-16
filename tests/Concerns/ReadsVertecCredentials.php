<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Tests\Concerns;

trait ReadsVertecCredentials
{
    /**
     * Reads a value from the environment: a real environment variable or an <env> entry of phpunit.xml.
     */
    protected function resolveEnvValue(string $key): string
    {
        $value = env($key);

        return is_string($value) ? $value : '';
    }
}

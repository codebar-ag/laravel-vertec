<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses;

use Saloon\Http\Response;

abstract class VertecResponse
{
    protected function __construct(protected readonly Response $response) {}

    public function successful(): bool
    {
        return $this->response->successful();
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    public function status(): int
    {
        return $this->response->status();
    }
}

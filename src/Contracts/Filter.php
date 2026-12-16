<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Contracts;

interface Filter
{
    /** @var array<int, string> */
    public array $customFields { get; }

    /** @var array<string, string|bool|null> */
    public array $whereCustomFields { get; }

    public ?int $limit { get; }

    public int $offset { get; }
}

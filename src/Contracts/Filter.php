<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Contracts;

/**
 * What every filter DTO of a query has: the page that is read and the custom fields that are read and filtered by.
 */
interface Filter
{
    /** @var array<int, string> The names of the custom fields (Zusatzfelder) to read for every object. */
    public array $customFields { get; }

    /** @var array<string, string|bool|null> The value of each custom field the objects are filtered by, by the name of the field. */
    public array $whereCustomFields { get; }

    /** The number of objects that are read at most. Null: all of them. */
    public ?int $limit { get; }

    /** The number of objects that are skipped before the first one that is read. */
    public int $offset { get; }
}

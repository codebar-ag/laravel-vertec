<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Employees;

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class EmployeeDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public readonly string $id,
        public readonly ?string $name,
        public readonly ?string $abbreviation,
        public readonly array $values,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function fromResponse(array $data): self
    {
        return new self(
            id: Value::string($data, 'objid'),
            name: Value::nullableString($data, 'name'),
            abbreviation: Value::nullableString($data, 'kuerzel'),
            values: Arr::except($data, 'objid'),
        );
    }
}

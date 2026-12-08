<?php

namespace CodebarAg\Vertec\Dto\Employees;

use Illuminate\Support\Arr;

class EmployeeDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $abbreviation,
        public array $values,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromResponse(array $data): self
    {
        $id = Arr::get($data, 'objid', '');
        $name = Arr::get($data, 'name');
        $abbreviation = Arr::get($data, 'kuerzel');

        return new self(
            id: is_string($id) ? $id : '',
            name: is_string($name) ? $name : null,
            abbreviation: is_string($abbreviation) ? $abbreviation : null,
            values: Arr::except($data, 'objid'),
        );
    }
}

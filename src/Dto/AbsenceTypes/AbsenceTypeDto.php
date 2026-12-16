<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\AbsenceTypes;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

class AbsenceTypeDto
{
    /**
     * @param  array<string, string|null>  $customFields
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $code,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly bool $active,
        public readonly int $kind,
        public readonly ?string $kindName,
        public readonly int $priority,
        public readonly ?string $remarks,
        public readonly ?CarbonImmutable $createdAt,
        public readonly ?CarbonImmutable $modifiedAt,
        public readonly array $customFields,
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
            code: Value::nullableString($data, 'code'),
            name: Value::nullableString($data, 'typeName'),
            description: Value::nullableString($data, 'description'),
            active: Value::bool($data, 'active'),
            kind: Value::int($data, 'kind'),
            kindName: Value::nullableString($data, 'kindName'),
            priority: Value::int($data, 'priority'),
            remarks: Value::nullableString($data, 'remarks'),
            createdAt: Value::nullableDateTime($data, 'creationDateTime'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Value::members($data),
        );
    }
}

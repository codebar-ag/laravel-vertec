<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

class ProjectDto
{
    /**
     * @param  array<string, string|null>  $customFields
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $code,
        public readonly ?string $regarding,
        public readonly ?string $description,
        public readonly ?string $projectNumber,
        public readonly ?string $documentPath,
        public readonly ?string $managerId,
        public readonly ?string $managerAbbreviation,
        public readonly ?string $typeId,
        public readonly ?string $typeName,
        public readonly ?bool $active,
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
            regarding: Value::nullableString($data, 'regarding'),
            description: Value::nullableString($data, 'description'),
            projectNumber: Value::nullableString($data, 'projectnumber'),
            documentPath: Value::nullableString($data, 'docPath'),
            managerId: Value::nullableReference($data, 'projectmanager'),
            managerAbbreviation: Value::nullableString($data, 'managerAbbreviation'),
            typeId: Value::nullableReference($data, 'type'),
            typeName: Value::nullableString($data, 'typeName'),
            active: Value::nullableBool($data, 'active'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Value::members($data),
        );
    }
}

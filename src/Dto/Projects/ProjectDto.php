<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class ProjectDto
{
    /**
     * @param  string|null  $regarding  What the project is about (German: "Betreffend").
     * @param  string|null  $description  Description of the project (German: "Beschrieb").
     * @param  string|null  $projectNumber  A number of its own next to the code.
     * @param  string|null  $documentPath  The folder the documents of the project are kept in.
     * @param  string|null  $managerId  Object id of the project manager, matches UserDto::$id.
     * @param  string|null  $managerAbbreviation  Abbreviation of the project manager.
     * @param  string|null  $typeId  Object id of the project type.
     * @param  string|null  $typeName  Designation of the project type, for example "Produktiv".
     * @param  CarbonImmutable|null  $modifiedAt  When the project was last changed.
     * @param  array<string, string|null>  $customFields  The custom fields that were asked for, by name; null when a field is empty.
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
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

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
     * @param  string|null  $regarding  Vertec member "betreffend".
     * @param  string|null  $description  Vertec member "beschrieb".
     * @param  string|null  $projectNumber  Vertec member "projektnummer", a number of its own next to the code.
     * @param  string|null  $documentPath  Vertec member "dokPfad", the folder the documents of the project are kept in.
     * @param  string|null  $managerId  Object id of the project manager, matches UserDto::$id.
     * @param  string|null  $managerAbbreviation  Abbreviation of the project manager.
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
            regarding: Value::nullableString($data, 'betreffend'),
            description: Value::nullableString($data, 'beschrieb'),
            projectNumber: Value::nullableString($data, 'projektnummer'),
            documentPath: Value::nullableString($data, 'dokPfad'),
            managerId: Value::nullableReference($data, ['projectmanager', 'projektleiter']),
            managerAbbreviation: Value::nullableString($data, 'managerAbbreviation'),
            active: Value::nullableBool($data, 'aktiv'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

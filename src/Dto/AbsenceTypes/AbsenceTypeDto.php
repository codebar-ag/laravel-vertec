<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\AbsenceTypes;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class AbsenceTypeDto
{
    /**
     * @param  string|null  $code  Code of the absence type, for example "VAC". It does not depend on a language.
     * @param  string|null  $name  Name of the absence type in the language of the API user, as AbsenceDto::$typeName.
     * @param  int  $kind  The number Vertec keeps for the kind of the absence type.
     * @param  string|null  $kindName  The text of the kind in the language of the API user.
     * @param  int  $priority  Priority of the absence type.
     * @param  string|null  $remarks  Remarks on the absence type (German: "Bemerkung").
     * @param  CarbonImmutable|null  $createdAt  When the absence type was created.
     * @param  CarbonImmutable|null  $modifiedAt  When the absence type was last changed.
     * @param  array<string, string|null>  $customFields  The custom fields that were asked for, by name; null when a field is empty.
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
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

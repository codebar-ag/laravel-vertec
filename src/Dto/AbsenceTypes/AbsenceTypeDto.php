<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\AbsenceTypes;

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class AbsenceTypeDto
{
    /**
     * @param  string|null  $code  Code of the absence type, for example "VAC". It does not depend on a language.
     * @param  string|null  $name  Name of the absence type in the language of the API user, as AbsenceDto::$typeName.
     * @param  array<string, string|null>  $customFields  The custom fields that were asked for, by name; null when a field is empty.
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $code,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly bool $active,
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
            customFields: Value::customFields($data),
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

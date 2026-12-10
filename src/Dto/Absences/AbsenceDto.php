<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class AbsenceDto
{
    /**
     * @param  string|null  $userId  Object id of the user the absence belongs to; null when the absence belongs to a group.
     * @param  string|null  $userAbbreviation  Abbreviation of that user; null when the absence belongs to a group.
     * @param  string|null  $typeId  Object id of the absence type; null when the absence has none.
     * @param  CarbonImmutable  $from  First day of the absence.
     * @param  CarbonImmutable|null  $to  Last day of the absence; null when it is a single day.
     * @param  int|null  $minutes  Minutes of an hourly absence; null when it covers whole days.
     * @param  CarbonImmutable|null  $modifiedAt  When the absence was last changed.
     * @param  array<string, string|null>  $customFields  The custom fields that were asked for, by name; null when a field is empty.
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $userId,
        public readonly ?string $userAbbreviation,
        public readonly ?string $typeId,
        public readonly ?string $typeCode,
        public readonly ?string $typeName,
        public readonly CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
        public readonly ?int $minutes,
        public readonly bool $active,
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
            userId: Value::bool($data, 'userIsUser') ? Value::reference($data, 'user') : null,
            userAbbreviation: Value::nullableString($data, 'userAbbreviation'),
            typeId: Value::nullableReference($data, 'typelink'),
            typeCode: Value::nullableString($data, 'typeCode'),
            typeName: Value::nullableString($data, 'typeName'),
            from: Value::date($data, 'entryDate'),
            to: Value::nullableDate($data, 'endDate'),
            minutes: Value::nullableInt($data, 'minutesAbsent'),
            active: Value::bool($data, 'active'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

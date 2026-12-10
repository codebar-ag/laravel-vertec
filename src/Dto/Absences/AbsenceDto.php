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
     * @param  string  $userId  Object id of the user the absence belongs to.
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
        public readonly string $userId,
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
            userId: Value::reference($data, ['user', 'bearbeiter']),
            userAbbreviation: Value::nullableString($data, 'userAbbreviation'),
            typeId: Value::nullableReference($data, ['typelink', 'typLink']),
            typeCode: Value::nullableString($data, 'typeCode'),
            typeName: Value::nullableString($data, 'typeName'),
            from: Value::date($data, 'datum'),
            to: Value::nullableDate($data, 'bisDatum'),
            minutes: Value::nullableInt($data, 'minutenAbwesend'),
            active: Value::bool($data, 'aktiv'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Arr::except($data, ['objid', Value::CUSTOM_FIELDS]),
        );
    }
}

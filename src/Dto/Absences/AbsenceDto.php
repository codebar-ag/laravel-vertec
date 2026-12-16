<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

class AbsenceDto
{
    /**
     * @param  array<string, string|null>  $customFields
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $userId,
        public readonly ?string $userAbbreviation,
        public readonly ?string $groupId,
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
            groupId: Value::bool($data, 'userIsUser') ? null : Value::nullableReference($data, 'user'),
            typeId: Value::nullableReference($data, 'typelink'),
            typeCode: Value::nullableString($data, 'typeCode'),
            typeName: Value::nullableString($data, 'typeName'),
            from: Value::date($data, 'entryDate'),
            to: Value::nullableDate($data, 'endDate'),
            minutes: Value::nullableInt($data, 'minutesAbsent'),
            active: Value::bool($data, 'active'),
            modifiedAt: Value::nullableDateTime($data, 'modifiedDateTime'),
            customFields: Value::customFields($data),
            values: Value::members($data),
        );
    }
}

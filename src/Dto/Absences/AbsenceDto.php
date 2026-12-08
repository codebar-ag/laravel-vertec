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
     * @param  string  $employeeId  Object id of the user the absence belongs to.
     * @param  string|null  $typeId  Object id of the absence type; null when the absence has none.
     * @param  CarbonImmutable  $from  First day of the absence.
     * @param  CarbonImmutable|null  $to  Last day of the absence; null when it is a single day.
     * @param  int|null  $minutes  Minutes of an hourly absence; null when it covers whole days.
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly string $employeeId,
        public readonly ?string $typeId,
        public readonly ?string $typeCode,
        public readonly ?string $typeName,
        public readonly CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
        public readonly ?int $minutes,
        public readonly bool $active,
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
            employeeId: Value::reference($data, ['user', 'bearbeiter']),
            typeId: Value::nullableReference($data, ['typelink', 'typLink']),
            typeCode: Value::nullableString($data, 'typeCode'),
            typeName: Value::nullableString($data, 'typeName'),
            from: Value::date($data, 'datum'),
            to: Value::nullableDate($data, 'bisDatum'),
            minutes: Value::nullableInt($data, 'minutenAbwesend'),
            active: Value::bool($data, 'aktiv'),
            values: Arr::except($data, 'objid'),
        );
    }
}

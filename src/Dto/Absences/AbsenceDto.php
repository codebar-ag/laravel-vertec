<?php

namespace CodebarAg\Vertec\Dto\Absences;

use Illuminate\Support\Arr;

class AbsenceDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public string $id,
        public ?string $employeeId,
        public ?string $from,
        public ?string $to,
        public ?int $minutes,
        public array $values,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromResponse(array $data): self
    {
        $id = Arr::get($data, 'objid', '');
        $employee = Arr::get($data, 'bearbeiter');
        $employeeId = is_array($employee) ? Arr::get($employee, 'objlist.objref') : $employee;
        $from = Arr::get($data, 'datum');
        $to = Arr::get($data, 'bisDatum');
        $minutes = Arr::get($data, 'minutenAbwesend');

        return new self(
            id: is_string($id) ? $id : '',
            employeeId: is_string($employeeId) && $employeeId !== '' ? $employeeId : null,
            from: is_string($from) && $from !== '' ? $from : null,
            to: is_string($to) && $to !== '' ? $to : null,
            minutes: is_numeric($minutes) ? (int) $minutes : null,
            values: Arr::except($data, 'objid'),
        );
    }
}

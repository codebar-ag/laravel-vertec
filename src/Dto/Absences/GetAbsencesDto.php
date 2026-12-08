<?php

namespace CodebarAg\Vertec\Dto\Absences;

use DateTimeInterface;

class GetAbsencesDto
{
    /**
     * @param  string|int|null  $employeeId  Only absences of this employee (Vertec object id).
     * @param  DateTimeInterface|null  $from  Only absences that end on or after this day.
     * @param  DateTimeInterface|null  $to  Only absences that start on or before this day.
     * @param  string|null  $typeCode  Only absences of the type with this code, for example "VAC".
     * @param  bool|null  $active  Only active (true) or only inactive (false) absences.
     */
    public function __construct(
        public string|int|null $employeeId = null,
        public ?DateTimeInterface $from = null,
        public ?DateTimeInterface $to = null,
        public ?string $typeCode = null,
        public ?bool $active = null,
    ) {}
}

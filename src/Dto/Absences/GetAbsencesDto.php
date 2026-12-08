<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use DateTimeInterface;

class GetAbsencesDto
{
    /**
     * @param  string|null  $employeeId  Only absences of this employee (Vertec object id).
     * @param  DateTimeInterface|null  $from  Only absences that end on or after this day.
     * @param  DateTimeInterface|null  $to  Only absences that start on or before this day.
     * @param  string|null  $typeCode  Only absences of the type with this code, for example "VAC".
     * @param  bool|null  $active  Only active (true) or only inactive (false) absences.
     */
    public function __construct(
        public readonly ?string $employeeId = null,
        public readonly ?DateTimeInterface $from = null,
        public readonly ?DateTimeInterface $to = null,
        public readonly ?string $typeCode = null,
        public readonly ?bool $active = null,
    ) {}
}

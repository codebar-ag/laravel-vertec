<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use DateTimeInterface;

class GetAbsencesDto
{
    /**
     * @param  string|null  $userId  Only absences of this user (Vertec object id).
     * @param  DateTimeInterface|null  $from  Only absences that end on or after this day.
     * @param  DateTimeInterface|null  $to  Only absences that start on or before this day.
     * @param  string|null  $typeCode  Only absences of the type with this code, for example "VAC".
     * @param  bool|null  $active  Only active (true) or only inactive (false) absences.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every absence.
     */
    public function __construct(
        public readonly ?string $userId = null,
        public readonly ?DateTimeInterface $from = null,
        public readonly ?DateTimeInterface $to = null,
        public readonly ?string $typeCode = null,
        public readonly ?bool $active = null,
        public readonly array $customFields = [],
    ) {}
}

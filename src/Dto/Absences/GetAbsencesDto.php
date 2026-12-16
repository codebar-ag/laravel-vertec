<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use CodebarAg\Vertec\Contracts\Filter;
use DateTimeInterface;

class GetAbsencesDto implements Filter
{
    /**
     * @param  string|null  $userId  Only absences of this user (Vertec object id).
     * @param  DateTimeInterface|null  $from  Only absences that end on or after this day.
     * @param  DateTimeInterface|null  $to  Only absences that start on or before this day.
     * @param  DateTimeInterface|null  $startsFrom  Only absences whose first day is this day or later. Unlike $from, an absence that began before this day and still runs on it is left out.
     * @param  string|null  $typeCode  Only absences of the type with this code, for example "VAC".
     * @param  bool|null  $active  Only active (true) or only inactive (false) absences.
     * @param  bool|null  $hasUser  Only absences of a user (true), or only those of a group of users or of no one (false).
     * @param  array<int, string>  $typeIds  Only absences of one of these types (Vertec object ids), see AbsenceTypeDto::$id. Empty: of any type.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every absence.
     * @param  array<string, string|bool|null>  $whereCustomFields  Only absences whose custom fields have these values, by the name of the field: a text the field is exactly, true or false for a yes/no field, null for a field without a value.
     * @param  int|null  $limit  The number of absences that are read at most, in the order of their object id. Null: all of them.
     * @param  int  $offset  The number of absences that are skipped before the first one that is read. Needs a limit.
     */
    public function __construct(
        public readonly ?string $userId = null,
        public readonly ?DateTimeInterface $from = null,
        public readonly ?DateTimeInterface $to = null,
        public readonly ?DateTimeInterface $startsFrom = null,
        public readonly ?string $typeCode = null,
        public readonly ?bool $active = null,
        public readonly ?bool $hasUser = null,
        public readonly array $typeIds = [],
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\AbsenceTypes;

class GetAbsenceTypesDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) absence types.
     * @param  string|null  $code  Only the absence type with exactly this code, for example "VAC".
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every absence type.
     * @param  array<string, string|bool|null>  $whereCustomFields  Only absence types whose custom fields have these values, by the name of the field: a text the field is exactly, true or false for a yes/no field, null for a field without a value.
     * @param  int|null  $limit  The number of absence types that are read at most, in the order of their object id. Null: all of them.
     * @param  int  $offset  The number of absence types that are skipped before the first one that is read. Needs a limit.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $code = null,
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

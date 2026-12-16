<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use CodebarAg\Vertec\Contracts\Filter;
use DateTimeInterface;

class GetProjectsDto implements Filter
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) projects.
     * @param  string|null  $code  Only the project with exactly this code.
     * @param  string|null  $typeContains  Only projects whose project type has this text in its designation, for example "Prod".
     * @param  DateTimeInterface|null  $modifiedSince  Only projects that were changed at or after this point in time.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every project.
     * @param  array<string, string|bool|null>  $whereCustomFields  Only projects whose custom fields have these values, by the name of the field: a text the field is exactly, true or false for a yes/no field, null for a field without a value.
     * @param  int|null  $limit  The number of projects that are read at most, in the order of their object id. Null: all of them.
     * @param  int  $offset  The number of projects that are skipped before the first one that is read. Needs a limit.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $code = null,
        public readonly ?string $typeContains = null,
        public readonly ?DateTimeInterface $modifiedSince = null,
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

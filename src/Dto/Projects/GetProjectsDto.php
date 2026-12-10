<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use DateTimeInterface;

class GetProjectsDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) projects.
     * @param  string|null  $code  Only the project with exactly this code.
     * @param  string|null  $typeContains  Only projects whose project type has this text in its designation, for example "Prod".
     * @param  DateTimeInterface|null  $modifiedSince  Only projects that were changed at or after this point in time.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every project.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $code = null,
        public readonly ?string $typeContains = null,
        public readonly ?DateTimeInterface $modifiedSince = null,
        public readonly array $customFields = [],
    ) {}
}

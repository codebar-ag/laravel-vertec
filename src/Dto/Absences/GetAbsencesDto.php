<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Absences;

use CodebarAg\Vertec\Contracts\Filter;
use DateTimeInterface;

class GetAbsencesDto implements Filter
{
    /**
     * @param  array<int, string>  $typeIds
     * @param  array<int, string>  $typeCodes
     * @param  array<int, string>  $customFields
     * @param  array<string, string|bool|null>  $whereCustomFields
     */
    public function __construct(
        public readonly ?string $userId = null,
        public readonly ?DateTimeInterface $from = null,
        public readonly ?DateTimeInterface $to = null,
        public readonly ?DateTimeInterface $startsFrom = null,
        public readonly ?string $typeCode = null,
        public readonly ?bool $active = null,
        public readonly ?bool $hasUser = null,
        public readonly ?string $userGroupId = null,
        public readonly array $typeIds = [],
        public readonly array $typeCodes = [],
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

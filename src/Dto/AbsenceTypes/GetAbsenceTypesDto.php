<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\AbsenceTypes;

use CodebarAg\Vertec\Contracts\Filter;
use DateTimeInterface;

class GetAbsenceTypesDto implements Filter
{
    /**
     * @param  array<int, string>  $customFields
     * @param  array<string, string|bool|null>  $whereCustomFields
     * @param  array<int, string>  $codes
     * @param  array<int, string>  $ids
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $code = null,
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
        public readonly array $codes = [],
        public readonly array $ids = [],
        public readonly ?int $kind = null,
        public readonly ?DateTimeInterface $modifiedSince = null,
    ) {}
}

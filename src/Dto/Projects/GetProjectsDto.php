<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use CodebarAg\Vertec\Contracts\Filter;
use DateTimeInterface;

class GetProjectsDto implements Filter
{
    /**
     * @param  array<int, string>  $customFields
     * @param  array<string, string|bool|null>  $whereCustomFields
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

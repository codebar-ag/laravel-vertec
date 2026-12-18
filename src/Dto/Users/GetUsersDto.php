<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Users;

use CodebarAg\Vertec\Contracts\Filter;

class GetUsersDto implements Filter
{
    /**
     * @param  array<int, string>  $customFields
     * @param  array<string, string|bool|null>  $whereCustomFields
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $groupId = null,
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

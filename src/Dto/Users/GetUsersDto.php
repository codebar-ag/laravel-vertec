<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Users;

use CodebarAg\Vertec\Contracts\Filter;

class GetUsersDto implements Filter
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) users.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every user.
     * @param  array<string, string|bool|null>  $whereCustomFields  Only users whose custom fields have these values, by the name of the field: a text the field is exactly, true or false for a yes/no field, null for a field without a value.
     * @param  int|null  $limit  The number of users that are read at most, in the order of their object id. Null: all of them.
     * @param  int  $offset  The number of users that are skipped before the first one that is read. Needs a limit.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly array $customFields = [],
        public readonly array $whereCustomFields = [],
        public readonly ?int $limit = null,
        public readonly int $offset = 0,
    ) {}
}

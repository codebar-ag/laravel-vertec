<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Users;

class GetUsersDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) users.
     * @param  array<int, string>  $customFields  Names of the custom fields (Zusatzfelder) to read for every user.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly array $customFields = [],
    ) {}
}

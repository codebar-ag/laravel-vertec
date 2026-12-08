<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Employees;

class GetEmployeesDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) employees.
     */
    public function __construct(
        public readonly ?bool $active = null,
    ) {}
}

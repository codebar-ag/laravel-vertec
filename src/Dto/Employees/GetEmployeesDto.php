<?php

namespace CodebarAg\Vertec\Dto\Employees;

class GetEmployeesDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) employees.
     */
    public function __construct(
        public ?bool $active = null,
    ) {}
}

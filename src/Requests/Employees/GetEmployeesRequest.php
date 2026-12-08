<?php

namespace CodebarAg\Vertec\Requests\Employees;

use CodebarAg\Vertec\Requests\QueryRequest;

class GetEmployeesRequest extends QueryRequest
{
    protected function ocl(): string
    {
        return 'projektbearbeiter';
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['name', 'kuerzel'];
    }
}

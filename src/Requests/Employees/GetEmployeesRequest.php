<?php

namespace CodebarAg\Vertec\Requests\Employees;

use CodebarAg\Vertec\Dto\Employees\GetEmployeesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetEmployeesRequest extends QueryRequest
{
    public function __construct(protected ?GetEmployeesDto $filter = null) {}

    protected function ocl(): string
    {
        $conditions = [];

        if ($this->filter?->active !== null) {
            $conditions[] = $this->filter->active ? 'aktiv' : 'not aktiv';
        }

        return Ocl::select('projektbearbeiter', $conditions);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['name', 'kuerzel'];
    }
}

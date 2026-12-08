<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Employees;

use CodebarAg\Vertec\Dto\Employees\GetEmployeesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetEmployeesRequest extends QueryRequest
{
    public function __construct(protected readonly GetEmployeesDto $filter = new GetEmployeesDto) {}

    protected function ocl(): string
    {
        return Ocl::select('projektbearbeiter', [
            Ocl::whereFlag('aktiv', $this->filter->active),
        ]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['name', 'kuerzel'];
    }
}

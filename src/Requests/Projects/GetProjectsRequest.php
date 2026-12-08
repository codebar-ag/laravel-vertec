<?php

namespace CodebarAg\Vertec\Requests\Projects;

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetProjectsRequest extends QueryRequest
{
    public function __construct(protected ?GetProjectsDto $filter = null) {}

    protected function ocl(): string
    {
        $conditions = [];

        if ($this->filter?->active !== null) {
            $conditions[] = $this->filter->active ? 'aktiv' : 'not aktiv';
        }

        if ($this->filter?->code !== null) {
            $conditions[] = 'code = '.Ocl::string($this->filter->code);
        }

        return Ocl::select('projekt', $conditions);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['code', 'betreffend', 'aktiv'];
    }
}

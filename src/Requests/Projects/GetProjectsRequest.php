<?php

namespace CodebarAg\Vertec\Requests\Projects;

use CodebarAg\Vertec\Requests\QueryRequest;

class GetProjectsRequest extends QueryRequest
{
    protected function ocl(): string
    {
        return 'projekt';
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['code', 'betreffend', 'aktiv'];
    }
}

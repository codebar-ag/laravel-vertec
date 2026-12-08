<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Projects;

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetProjectsRequest extends QueryRequest
{
    public function __construct(protected readonly GetProjectsDto $filter = new GetProjectsDto) {}

    protected function ocl(): string
    {
        return Ocl::select('projekt', [
            Ocl::whereFlag('aktiv', $this->filter->active),
            Ocl::whereString('code', $this->filter->code),
        ]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['code', 'betreffend', 'aktiv'];
    }
}

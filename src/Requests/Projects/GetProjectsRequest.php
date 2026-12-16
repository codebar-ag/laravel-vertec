<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Projects;

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Projects\GetProjectsTranslation;
use CodebarAg\Vertec\Translations\Translation;

/** @extends QueryRequest<GetProjectsDto> */
class GetProjectsRequest extends QueryRequest
{
    public function __construct(GetProjectsDto $filter = new GetProjectsDto)
    {
        parent::__construct($filter);
    }

    /** @return class-string<Translation> */
    protected function translation(): string
    {
        return GetProjectsTranslation::class;
    }

    protected function ocl(): string
    {
        return Ocl::select($this->objects('project'), [
            Ocl::whereFlag($this->key('active'), $this->filter->active),
            Ocl::whereString($this->key('code'), $this->filter->code),
            Ocl::whereContains($this->path('type.designation'), $this->filter->typeContains),
            Ocl::whereAtOrAfter($this->key('modifiedDateTime'), $this->filter->modifiedSince),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['code', 'regarding', 'description', 'projectnumber', 'docPath', 'projectmanager', 'type', 'active', 'modifiedDateTime'];
    }

    /** @return array<string, string> */
    protected function expressions(): array
    {
        return [
            'managerAbbreviation' => $this->path('projectmanager.abbreviation'),
            'typeName' => $this->path('type.designation'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Projects;

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Projects\GetProjectsTranslation;
use CodebarAg\Vertec\Translations\Translation;

class GetProjectsRequest extends QueryRequest
{
    public function __construct(protected readonly GetProjectsDto $filter = new GetProjectsDto) {}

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

    /**
     * Code, regarding, description, project number, document path, project manager, project type, active, last change.
     *
     * @return array<int, string>
     */
    protected function members(): array
    {
        return ['code', 'regarding', 'description', 'projectnumber', 'docPath', 'projectmanager', 'type', 'active', 'modifiedDateTime'];
    }

    /**
     * The project manager and the project type members only return an object id, so the abbreviation of the
     * manager and the designation of the type are asked for on top.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'managerAbbreviation' => $this->path('projectmanager.abbreviation'),
            'typeName' => $this->path('type.designation'),
        ];
    }

    public function limit(): ?int
    {
        return $this->filter->limit;
    }

    public function offset(): int
    {
        return $this->filter->offset;
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}

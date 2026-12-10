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
        return Ocl::select('project', [
            Ocl::whereFlag('active', $this->filter->active),
            Ocl::whereString('code', $this->filter->code),
            Ocl::whereContains('type.designation', $this->filter->typeContains),
            Ocl::whereAtOrAfter('modifiedDateTime', $this->filter->modifiedSince),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /**
     * The members are asked for by their English names: code, regarding, description, project number, document path,
     * project manager, project type, active, last change.
     *
     * @return array<string, string>
     */
    protected function members(): array
    {
        return [
            'code' => 'code',
            'regarding' => 'betreffend',
            'description' => 'beschrieb',
            'projectnumber' => 'projektnummer',
            'docPath' => 'dokPfad',
            'projectmanager' => 'projektleiter',
            'type' => 'typ',
            'active' => 'aktiv',
            'modifiedDateTime' => 'modifiedDateTime',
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

    /**
     * The project manager and the project type members only return an object id, so the abbreviation of the
     * manager and the designation of the type are asked for on top.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'managerAbbreviation' => 'projectmanager.abbreviation',
            'typeName' => 'type.designation',
        ];
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}

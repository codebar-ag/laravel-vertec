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
            Ocl::whereContains('typ.bezeichnung', $this->filter->typeContains),
            Ocl::whereAtOrAfter('modifiedDateTime', $this->filter->modifiedSince),
        ]);
    }

    /**
     * Vertec names the members in German: code, regarding, description, project number, document path,
     * project manager, active, last change.
     *
     * @return array<int, string>
     */
    protected function members(): array
    {
        return ['code', 'betreffend', 'beschrieb', 'projektnummer', 'dokPfad', 'projektleiter', 'aktiv', 'modifiedDateTime'];
    }

    /**
     * The project manager member only returns the id of the user, so the abbreviation is asked for on top.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'managerAbbreviation' => 'projektleiter.kuerzel',
        ];
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}

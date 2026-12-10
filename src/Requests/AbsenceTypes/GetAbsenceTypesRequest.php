<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\AbsenceTypes;

use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetAbsenceTypesRequest extends QueryRequest
{
    public function __construct(protected readonly GetAbsenceTypesDto $filter = new GetAbsenceTypesDto) {}

    protected function ocl(): string
    {
        return Ocl::select('absencetype', [
            Ocl::whereFlag('active', $this->filter->active),
            Ocl::whereString('code', $this->filter->code),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /** @return array<string, string> */
    protected function members(): array
    {
        return [
            'code' => 'code',
            'description' => 'beschrieb',
            'active' => 'aktiv',
        ];
    }

    /**
     * The name of an absence type is no member: it is the text Vertec shows for the type, as for the type of an absence.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'typeName' => 'asString',
        ];
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }

    public function limit(): ?int
    {
        return $this->filter->limit;
    }

    public function offset(): int
    {
        return $this->filter->offset;
    }
}

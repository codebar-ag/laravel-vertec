<?php

namespace CodebarAg\Vertec\Requests\Absences;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetAbsencesRequest extends QueryRequest
{
    public function __construct(protected ?GetAbsencesDto $filter = null) {}

    protected function ocl(): string
    {
        $conditions = [];

        if ($this->filter?->employeeId !== null) {
            $conditions[] = 'bearbeiter.objid = '.Ocl::id($this->filter->employeeId);
        }

        if ($this->filter?->from !== null) {
            // An absence of a single day has no end date: its first day is its last day.
            $from = Ocl::date($this->filter->from);
            $conditions[] = '(bisDatum >= '.$from.") or ((bisDatum.asString = '') and (datum >= ".$from.'))';
        }

        if ($this->filter?->to !== null) {
            $conditions[] = 'datum <= '.Ocl::date($this->filter->to);
        }

        if ($this->filter?->typeCode !== null) {
            $conditions[] = 'typLink.code = '.Ocl::string($this->filter->typeCode);
        }

        if ($this->filter?->active !== null) {
            $conditions[] = $this->filter->active ? 'aktiv' : 'not aktiv';
        }

        return Ocl::select('abwesenheit', $conditions);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['bearbeiter', 'typLink', 'datum', 'bisDatum', 'minutenAbwesend', 'aktiv'];
    }

    /** @return array<string, string> */
    protected function expressions(): array
    {
        return [
            'typeCode' => 'typLink.code',
            'typeName' => 'typLink.asString',
        ];
    }
}

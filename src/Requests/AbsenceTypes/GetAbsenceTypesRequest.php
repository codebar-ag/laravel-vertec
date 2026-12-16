<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\AbsenceTypes;

use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\AbsenceTypes\GetAbsenceTypesTranslation;
use CodebarAg\Vertec\Translations\Translation;

/** @extends QueryRequest<GetAbsenceTypesDto> */
class GetAbsenceTypesRequest extends QueryRequest
{
    public function __construct(GetAbsenceTypesDto $filter = new GetAbsenceTypesDto)
    {
        parent::__construct($filter);
    }

    /** @return class-string<Translation> */
    protected function translation(): string
    {
        return GetAbsenceTypesTranslation::class;
    }

    protected function ocl(): string
    {
        return Ocl::select($this->objects('absencetype'), [
            Ocl::whereFlag($this->key('active'), $this->filter->active),
            Ocl::whereString($this->key('code'), $this->filter->code),
            Ocl::whereStringIn($this->key('code'), $this->filter->codes),
            Ocl::whereIdIn('objid', $this->filter->ids),
            Ocl::whereInt($this->key('kind'), $this->filter->kind),
            Ocl::whereAtOrAfter($this->key('modifiedDateTime'), $this->filter->modifiedSince),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['code', 'description', 'kind', 'priority', 'remarks', 'active', 'creationDateTime', 'modifiedDateTime'];
    }

    /** @return array<string, string> */
    protected function expressions(): array
    {
        return [
            'typeName' => 'asString',
            'kindName' => $this->key('kind').'.asString',
        ];
    }
}

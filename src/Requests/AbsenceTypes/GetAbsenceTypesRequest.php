<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\AbsenceTypes;

use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\AbsenceTypes\GetAbsenceTypesTranslation;
use CodebarAg\Vertec\Translations\Translation;

class GetAbsenceTypesRequest extends QueryRequest
{
    public function __construct(protected readonly GetAbsenceTypesDto $filter = new GetAbsenceTypesDto) {}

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

    /**
     * Code, description, kind, priority, remarks, active, creation, last change.
     *
     * @return array<int, string>
     */
    protected function members(): array
    {
        return ['code', 'description', 'kind', 'priority', 'remarks', 'active', 'creationDateTime', 'modifiedDateTime'];
    }

    /**
     * The name of an absence type is no member: it is the text Vertec shows for the type, as for the type of an absence.
     * The kind is returned as a number, so its text is asked for on top.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'typeName' => 'asString',
            'kindName' => $this->key('kind').'.asString',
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

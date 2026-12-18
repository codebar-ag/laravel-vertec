<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Absences;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Absences\GetAbsencesTranslation;
use CodebarAg\Vertec\Translations\Translation;
use DateTimeInterface;

/** @extends QueryRequest<GetAbsencesDto> */
class GetAbsencesRequest extends QueryRequest
{
    public function __construct(GetAbsencesDto $filter = new GetAbsencesDto)
    {
        parent::__construct($filter);
    }

    /** @return class-string<Translation> */
    protected function translation(): string
    {
        return GetAbsencesTranslation::class;
    }

    protected function ocl(): string
    {
        return Ocl::select($this->objects('absence'), [
            Ocl::whereId($this->key('user').'.objid', $this->filter->userId),
            $this->whereEndsOnOrAfter($this->filter->from),
            Ocl::whereOnOrBefore($this->key('entryDate'), $this->filter->to),
            Ocl::whereOnOrAfter($this->key('entryDate'), $this->filter->startsFrom),
            Ocl::whereString($this->path('typelink.code'), $this->filter->typeCode),
            Ocl::whereFlag($this->key('active'), $this->filter->active),
            Ocl::whereKindOf($this->key('user'), $this->class('user'), $this->filter->hasUser),
            Ocl::whereMemberOf($this->key('user'), $this->class('group'), $this->key('members'), $this->filter->userGroupId),
            Ocl::whereIdIn($this->key('typelink').'.objid', $this->filter->typeIds),
            Ocl::whereStringIn($this->path('typelink.code'), $this->filter->typeCodes),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    private function whereEndsOnOrAfter(?DateTimeInterface $day): ?string
    {
        if ($day === null) {
            return null;
        }

        $lastsSeveralDays = Ocl::whereOnOrAfter($this->key('endDate'), $day);
        $isSingleDay = Ocl::allOf(Ocl::whereEmpty($this->key('endDate')), Ocl::whereOnOrAfter($this->key('entryDate'), $day));

        return Ocl::anyOf($lastsSeveralDays, $isSingleDay);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['user', 'typelink', 'entryDate', 'endDate', 'minutesAbsent', 'active', 'modifiedDateTime'];
    }

    /** @return array<string, string> */
    protected function expressions(): array
    {
        $user = $this->key('user');
        $userClass = $this->class('user');
        $isUser = Ocl::whereKindOf($user, $userClass, true);

        return [
            'typeCode' => $this->path('typelink.code'),
            'typeName' => $this->key('typelink').'.asString',
            'userAbbreviation' => sprintf("if %s then %s.oclAsType(%s).%s else '' endif", $isUser, $user, $userClass, $this->key('abbreviation')),
            'userIsUser' => sprintf("if %s then 'Y' else 'N' endif", $isUser),
        ];
    }
}

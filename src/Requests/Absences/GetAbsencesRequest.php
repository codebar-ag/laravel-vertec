<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Absences;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Absences\GetAbsencesTranslation;
use CodebarAg\Vertec\Translations\Translation;
use DateTimeInterface;

class GetAbsencesRequest extends QueryRequest
{
    public function __construct(protected readonly GetAbsencesDto $filter = new GetAbsencesDto) {}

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
            Ocl::whereIdIn($this->key('typelink').'.objid', $this->filter->typeIds),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /**
     * The absence is not over before this day.
     *
     * An absence of a single day has no end date (endDate) in Vertec: its first day (entryDate) is its last day.
     */
    private function whereEndsOnOrAfter(?DateTimeInterface $day): ?string
    {
        if ($day === null) {
            return null;
        }

        $lastsSeveralDays = Ocl::whereOnOrAfter($this->key('endDate'), $day);
        $isSingleDay = Ocl::allOf(Ocl::whereEmpty($this->key('endDate')), Ocl::whereOnOrAfter($this->key('entryDate'), $day));

        return Ocl::anyOf($lastsSeveralDays, $isSingleDay);
    }

    /**
     * User, type, first day, last day, minutes absent, active, last change.
     *
     * @return array<int, string>
     */
    protected function members(): array
    {
        return ['user', 'typelink', 'entryDate', 'endDate', 'minutesAbsent', 'active', 'modifiedDateTime'];
    }

    /**
     * The type member only returns the id of the absence type, so its code and name are asked for on top,
     * and so is the abbreviation of the user.
     *
     * An absence belongs to a user or to a group of users, and only a user has an abbreviation.
     * The user member returns an id in both cases, so Vertec is asked which of the two it is.
     *
     * @return array<string, string>
     */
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

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Absences;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use DateTimeInterface;

class GetAbsencesRequest extends QueryRequest
{
    public function __construct(protected readonly GetAbsencesDto $filter = new GetAbsencesDto) {}

    protected function ocl(): string
    {
        return Ocl::select('absence', [
            Ocl::whereId('user.objid', $this->filter->userId),
            $this->whereEndsOnOrAfter($this->filter->from),
            Ocl::whereOnOrBefore('entryDate', $this->filter->to),
            Ocl::whereString('typelink.code', $this->filter->typeCode),
            Ocl::whereFlag('active', $this->filter->active),
            Ocl::whereKindOf('user', 'User', $this->filter->hasUser),
            Ocl::whereIdIn('typelink.objid', $this->filter->typeIds),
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

        $lastsSeveralDays = Ocl::whereOnOrAfter('endDate', $day);
        $isSingleDay = Ocl::allOf(Ocl::whereEmpty('endDate'), Ocl::whereOnOrAfter('entryDate', $day));

        return Ocl::anyOf($lastsSeveralDays, $isSingleDay);
    }

    /**
     * The members are asked for by their English names: user, type, first day, last day, minutes absent, active, last change.
     *
     * @return array<string, string>
     */
    protected function members(): array
    {
        return [
            'user' => 'bearbeiter',
            'typelink' => 'typlink',
            'entryDate' => 'datum',
            'endDate' => 'bisDatum',
            'minutesAbsent' => 'minutenAbwesend',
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
        return [
            'typeCode' => 'typelink.code',
            'typeName' => 'typelink.asString',
            'userAbbreviation' => "if user.oclIsKindOf(User) then user.oclAsType(User).abbreviation else '' endif",
            'userIsUser' => "if user.oclIsKindOf(User) then 'Y' else 'N' endif",
        ];
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}

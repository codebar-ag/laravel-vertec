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
        return Ocl::select('abwesenheit', [
            Ocl::whereId('bearbeiter.objid', $this->filter->userId),
            $this->whereEndsOnOrAfter($this->filter->from),
            Ocl::whereOnOrBefore('datum', $this->filter->to),
            Ocl::whereString('typLink.code', $this->filter->typeCode),
            Ocl::whereFlag('aktiv', $this->filter->active),
        ]);
    }

    /**
     * The absence is not over before this day.
     *
     * An absence of a single day has no end date (bisDatum) in Vertec: its first day (datum) is its last day.
     */
    private function whereEndsOnOrAfter(?DateTimeInterface $day): ?string
    {
        if ($day === null) {
            return null;
        }

        $lastsSeveralDays = Ocl::whereOnOrAfter('bisDatum', $day);
        $isSingleDay = Ocl::allOf(Ocl::whereEmpty('bisDatum'), Ocl::whereOnOrAfter('datum', $day));

        return Ocl::anyOf($lastsSeveralDays, $isSingleDay);
    }

    /**
     * Vertec names the members in German: user, type, first day, last day, minutes absent, active, last change.
     *
     * @return array<int, string>
     */
    protected function members(): array
    {
        return ['bearbeiter', 'typLink', 'datum', 'bisDatum', 'minutenAbwesend', 'aktiv', 'modifiedDateTime'];
    }

    /**
     * The type member only returns the id of the absence type, so its code and name are asked for on top,
     * and so is the abbreviation of the user.
     *
     * An absence belongs to a user or to a group of users, and only a user has an abbreviation.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [
            'typeCode' => 'typLink.code',
            'typeName' => 'typLink.asString',
            'userAbbreviation' => "if bearbeiter.oclIsKindOf(Projektbearbeiter) then bearbeiter.oclAsType(Projektbearbeiter).kuerzel else '' endif",
        ];
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}

<?php

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;

it('can get absences', function () {
    $response = Vertec::getAbsences();

    expect($response)->toBeInstanceOf(AbsenceResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(AbsenceDto::class);
})->group('live');

/**
 * The ids of the absences Vertec returns for a filter, next to the ids the same filter selects from all absences.
 *
 * @return array{0: array<int, string>, 1: array<int, string>}
 */
function filteredAbsenceIds(GetAbsencesDto $filter, Closure $matches): array
{
    $response = Vertec::getAbsences($filter);

    expect($response->error())->toBeNull();

    $ids = fn (array $absences) => collect($absences)->pluck('id')->sort()->values()->all();

    return [$ids($response->dto()), $ids(array_filter(Vertec::getAbsences()->dto(), $matches))];
}

it('filters absences by employee', function () {
    $employeeIds = collect(Vertec::getAbsences()->dto())->pluck('employeeId')->unique();

    expect($employeeIds)->not->toBeEmpty();

    foreach ($employeeIds as $employeeId) {
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(employeeId: $employeeId),
            fn ($absence) => $absence->employeeId === $employeeId,
        );

        expect($filtered)->toBe($expected);
    }
})->group('live');

it('filters absences by the period they overlap', function (string $from, string $to) {
    [$filtered, $expected] = filteredAbsenceIds(
        new GetAbsencesDto(from: new DateTimeImmutable($from), to: new DateTimeImmutable($to)),
        fn ($absence) => $absence->from->toDateString() <= $to && ($absence->to ?? $absence->from)->toDateString() >= $from,
    );

    expect($filtered)->toBe($expected);
})->with([
    ['2026-11-01', '2026-11-30'],
    ['2026-11-08', '2026-11-09'],
    ['2026-12-01', '2026-12-31'],
    ['2027-01-01', '2027-03-31'],
    ['1990-01-01', '1990-12-31'],
])->group('live');

it('filters absences by type and by the active flag', function () {
    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(typeCode: 'VAC'), fn ($absence) => $absence->typeCode === 'VAC');
    expect($filtered)->toBe($expected);

    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: true), fn ($absence) => $absence->active === true);
    expect($filtered)->toBe($expected);

    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: false), fn ($absence) => $absence->active === false);
    expect($filtered)->toBe($expected);
})->group('live');

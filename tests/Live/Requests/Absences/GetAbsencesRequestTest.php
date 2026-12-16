<?php

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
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

it('filters absences by whether they belong to a user', function () {
    foreach ([true, false] as $hasUser) {
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(hasUser: $hasUser),
            fn ($absence) => ($absence->userId !== null) === $hasUser,
        );

        expect($filtered)->toBe($expected);
    }
})->group('live');

it('reads the absence types and filters absences by them', function () {
    $types = collect(Vertec::getAbsenceTypes()->dto());

    expect($types)->not->toBeEmpty()
        ->and($types->pluck('code')->filter())->not->toBeEmpty();

    $used = collect(Vertec::getAbsences()->dto())->pluck('typeId')->filter()->unique()->values();

    expect($types->pluck('id')->all())->toContain(...$used->all());

    [$filtered, $expected] = filteredAbsenceIds(
        new GetAbsencesDto(typeIds: $used->take(2)->all()),
        fn ($absence) => $used->take(2)->contains($absence->typeId),
    );

    expect($filtered)->toBe($expected)->not->toBeEmpty();
})->group('live');

it('filters the absence types by their kind and by their ids', function () {
    $response = Vertec::getAbsenceTypes();

    expect($response->error())->toBeNull();

    $first = collect($response->dto())->first();

    if ($first === null) {
        return;
    }

    $byKind = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(kind: $first->kind));

    expect($byKind->error())->toBeNull()
        ->and(collect($byKind->dto())->pluck('id')->all())->toContain($first->id)
        ->and(collect($byKind->dto())->pluck('kind')->unique()->values()->all())->toBe([$first->kind]);

    $byId = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(ids: [$first->id]));

    expect($byId->error())->toBeNull()
        ->and(collect($byId->dto())->pluck('id')->all())->toBe([$first->id]);
})->group('live');

it('filters absences by user', function () {
    $userIds = collect(Vertec::getAbsences()->dto())->pluck('userId')->filter()->unique();

    expect($userIds)->not->toBeEmpty();

    foreach ($userIds as $userId) {
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(userId: $userId),
            fn ($absence) => $absence->userId === $userId,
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

it('filters absences by their first day', function () {
    $day = new DateTimeImmutable('2026-12-01');

    $response = Vertec::getAbsences(new GetAbsencesDto(startsFrom: $day));

    expect($response->error())->toBeNull();

    foreach ($response->dto() as $absence) {
        expect($absence->from->toDateString() >= $day->format('Y-m-d'))->toBeTrue();
    }
})->group('live');

it('filters absences by type and by the active flag', function () {
    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(typeCode: 'VAC'), fn ($absence) => $absence->typeCode === 'VAC');

    expect($filtered)->toBe($expected);

    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: true), fn ($absence) => $absence->active === true);

    expect($filtered)->toBe($expected);

    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: false), fn ($absence) => $absence->active === false);

    expect($filtered)->toBe($expected);
})->group('live');

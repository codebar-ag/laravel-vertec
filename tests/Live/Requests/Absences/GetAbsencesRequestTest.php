<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Tests\Support\UserGroups;

it('can get absences', function () {
    // Act
    $response = Vertec::getAbsences();

    // Assert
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
        // Act
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(hasUser: $hasUser),
            fn ($absence) => ($absence->userId !== null) === $hasUser,
        );

        // Assert
        expect($filtered)->toBe($expected);
    }
})->group('live');

it('reads the absence types and filters absences by them', function () {
    // Act
    $types = collect(Vertec::getAbsenceTypes()->dto());

    // Assert
    expect($types)->not->toBeEmpty()
        ->and($types->pluck('code')->filter())->not->toBeEmpty();

    // Act
    $used = collect(Vertec::getAbsences()->dto())->pluck('typeId')->filter()->unique()->values();

    // Assert
    expect($types->pluck('id')->all())->toContain(...$used->all());

    // Act
    [$filtered, $expected] = filteredAbsenceIds(
        new GetAbsencesDto(typeIds: $used->take(2)->all()),
        fn ($absence) => $used->take(2)->contains($absence->typeId),
    );

    // Assert
    expect($filtered)->toBe($expected)->not->toBeEmpty();
})->group('live');

it('filters the absence types by their kind and by their ids', function () {
    // Act
    $response = Vertec::getAbsenceTypes();

    // Assert
    expect($response->error())->toBeNull();

    // Arrange
    $first = collect($response->dto())->first();

    if ($first === null) {
        return;
    }

    // Act
    $byKind = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(kind: $first->kind));

    // Assert
    expect($byKind->error())->toBeNull()
        ->and(collect($byKind->dto())->pluck('id')->all())->toContain($first->id)
        ->and(collect($byKind->dto())->pluck('kind')->unique()->values()->all())->toBe([$first->kind]);

    // Act
    $byId = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(ids: [$first->id]));

    // Assert
    expect($byId->error())->toBeNull()
        ->and(collect($byId->dto())->pluck('id')->all())->toBe([$first->id]);
})->group('live');

it('filters absences by user', function () {
    // Act
    $userIds = collect(Vertec::getAbsences()->dto())->pluck('userId')->filter()->unique();

    // Assert
    expect($userIds)->not->toBeEmpty();

    foreach ($userIds as $userId) {
        // Act
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(userId: $userId),
            fn ($absence) => $absence->userId === $userId,
        );

        // Assert
        expect($filtered)->toBe($expected);
    }
})->group('live');

it('filters absences by the period they overlap', function (string $from, string $to) {
    // Act
    [$filtered, $expected] = filteredAbsenceIds(
        new GetAbsencesDto(from: new DateTimeImmutable($from), to: new DateTimeImmutable($to)),
        fn ($absence) => $absence->from->toDateString() <= $to && ($absence->to ?? $absence->from)->toDateString() >= $from,
    );

    // Assert
    expect($filtered)->toBe($expected);
})->with([
    ['2026-11-01', '2026-11-30'],
    ['2026-11-08', '2026-11-09'],
    ['2026-12-01', '2026-12-31'],
    ['2027-01-01', '2027-03-31'],
    ['1990-01-01', '1990-12-31'],
])->group('live');

it('filters absences by their first day', function () {
    // Arrange
    $day = new DateTimeImmutable('2026-12-01');

    // Act
    $response = Vertec::getAbsences(new GetAbsencesDto(startsFrom: $day));

    // Assert
    expect($response->error())->toBeNull();

    foreach ($response->dto() as $absence) {
        expect($absence->from->toDateString() >= $day->format('Y-m-d'))->toBeTrue();
    }
})->group('live');

it('filters absences by type and by the active flag', function () {
    // Act
    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(typeCode: 'VAC'), fn ($absence) => $absence->typeCode === 'VAC');

    // Assert
    expect($filtered)->toBe($expected);

    // Act
    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: true), fn ($absence) => $absence->active === true);

    // Assert
    expect($filtered)->toBe($expected);

    // Act
    [$filtered, $expected] = filteredAbsenceIds(new GetAbsencesDto(active: false), fn ($absence) => $absence->active === false);

    // Assert
    expect($filtered)->toBe($expected);
})->group('live');

it('filters absences by one of several type codes', function () {
    // Arrange
    $codes = collect(Vertec::getAbsences()->dto())->pluck('typeCode')->filter()->unique()->take(2)->values()->all();

    // Act
    [$filtered, $expected] = filteredAbsenceIds(
        new GetAbsencesDto(typeCodes: $codes),
        fn ($absence) => in_array($absence->typeCode, $codes, true),
    );

    // Assert
    expect($codes)->not->toBeEmpty()
        ->and($filtered)->toBe($expected);
})->group('live');

it('has a user, a group or no one for every absence, never both', function () {
    // Act
    $absences = Vertec::getAbsences()->dto();

    // Assert
    foreach ($absences as $absence) {
        expect($absence->userId !== null && $absence->groupId !== null)->toBeFalse();
    }
})->group('live');

it('filters absences by the user group: those of its members and those of the group itself', function () {
    // Arrange
    $groupIds = UserGroups::ids();
    $absencesOfAllGroups = 0;

    // Assert
    expect($groupIds)->not->toBeEmpty();

    foreach ($groupIds as $groupId) {
        // Arrange
        $memberIds = collect(Vertec::getUsers(new GetUsersDto(groupId: $groupId))->dto())->pluck('id');

        // Act
        [$filtered, $expected] = filteredAbsenceIds(
            new GetAbsencesDto(userGroupId: $groupId),
            fn ($absence) => $absence->groupId === $groupId || $memberIds->contains($absence->userId),
        );

        // Assert
        expect($filtered)->toBe($expected);

        $absencesOfAllGroups += count($filtered);
    }

    expect($absencesOfAllGroups)->toBeGreaterThan(0);
})->group('live');

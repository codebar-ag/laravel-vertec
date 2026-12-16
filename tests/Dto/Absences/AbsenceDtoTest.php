<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use Illuminate\Support\Arr;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function absenceData(array $overrides = []): array
{
    return array_merge([
        'objid' => '4711',
        'user' => ['objref' => '301'],
        'userIsUser' => 'Y',
        'entryDate' => '2026-12-10',
        'active' => '1',
    ], $overrides);
}

it('maps all fields from response', function () {
    // Act
    $dto = AbsenceDto::fromResponse([
        'objid' => '4712',
        'user' => ['objref' => '301'],
        'typelink' => ['objref' => '1002'],
        'typeCode' => 'VAC',
        'typeName' => 'Ferien',
        'entryDate' => '2026-12-10',
        'endDate' => '2026-12-11',
        'minutesAbsent' => '240',
        'active' => '1',
        'userAbbreviation' => 'MMU',
        'userIsUser' => 'Y',
        'modifiedDateTime' => '2026-12-01T08:15:00',
    ]);

    // Assert
    expect($dto->id)->toBe('4712')
        ->and($dto->userId)->toBe('301')
        ->and($dto->userAbbreviation)->toBe('MMU')
        ->and($dto->groupId)->toBeNull()
        ->and($dto->modifiedAt?->toDateTimeString())->toBe('2026-12-01 08:15:00')
        ->and($dto->typeId)->toBe('1002')
        ->and($dto->typeCode)->toBe('VAC')
        ->and($dto->typeName)->toBe('Ferien')
        ->and($dto->active)->toBeTrue()
        ->and($dto->from->toDateTimeString())->toBe('2026-12-10 00:00:00')
        ->and($dto->to?->toDateTimeString())->toBe('2026-12-11 00:00:00')
        ->and($dto->minutes)->toBe(240)
        ->and($dto->values)->not->toHaveKey('objid')
        ->and($dto->values['entryDate'])->toBe('2026-12-10');
});

it('sets the members Vertec may leave empty to null', function () {
    // Act
    $dto = AbsenceDto::fromResponse(absenceData(['typelink' => ['objref' => ''], 'typeCode' => '', 'endDate' => '', 'minutesAbsent' => '']));

    // Assert
    expect($dto->typeId)->toBeNull()
        ->and($dto->typeCode)->toBeNull()
        ->and($dto->typeName)->toBeNull()
        ->and($dto->to)->toBeNull()
        ->and($dto->minutes)->toBeNull();
});

it('maps the active flag', function (string $active, bool $expected) {
    // Act & Assert
    expect(AbsenceDto::fromResponse(absenceData(['active' => $active]))->active)->toBe($expected);
})->with([
    ['1', true],
    ['0', false],
    ['Y', true],
    ['N', false],
]);

it('reads the user from an object list', function () {
    // Arrange
    $data = absenceData(['user' => ['objlist' => ['objref' => '302']]]);

    // Act & Assert
    expect(AbsenceDto::fromResponse($data)->userId)->toBe('302');
});

it('has no user when the absence belongs to a group', function () {
    // Act
    $dto = AbsenceDto::fromResponse(absenceData(['user' => ['objref' => '77'], 'userIsUser' => 'N', 'userAbbreviation' => '']));

    // Assert
    expect($dto->userId)->toBeNull()
        ->and($dto->userAbbreviation)->toBeNull()
        ->and($dto->values['user'])->toBe(['objref' => '77']);
});

it('requires the members every absence has', function (string $key) {
    // Act & Assert
    AbsenceDto::fromResponse(Arr::except(absenceData(), $key));
})->with(['objid', 'user', 'userIsUser', 'entryDate', 'active'])->throws(InvalidResponseException::class);

it('rejects a value of the wrong type', function (string $key, string $value) {
    // Act & Assert
    AbsenceDto::fromResponse(absenceData([$key => $value]));
})->with([
    ['entryDate', '10.12.2026'],
    ['endDate', 'tomorrow'],
    ['active', 'maybe'],
    ['minutesAbsent', 'many'],
])->throws(InvalidResponseException::class);

it('has the id of the group when the absence belongs to a group', function () {
    // Act
    $dto = AbsenceDto::fromResponse(absenceData(['user' => ['objref' => '77'], 'userIsUser' => 'N']));

    // Assert
    expect($dto->groupId)->toBe('77')
        ->and($dto->userId)->toBeNull();
});

it('has neither a user nor a group when the absence belongs to no one', function () {
    // Act
    $dto = AbsenceDto::fromResponse(absenceData(['user' => ['objref' => ''], 'userIsUser' => 'N']));

    // Assert
    expect($dto->groupId)->toBeNull()
        ->and($dto->userId)->toBeNull();
});

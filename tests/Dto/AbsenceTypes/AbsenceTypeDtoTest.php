<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\AbsenceTypes\AbsenceTypeDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;

/** @return array<string, mixed> */
function absenceTypeData(): array
{
    return [
        'objid' => '101',
        'code' => 'TYPE1',
        'typeName' => 'Type 1',
        'description' => 'Description 1',
        'active' => '1',
        'kind' => '0',
        'kindName' => 'Kind 1',
        'priority' => '2',
        'remarks' => 'Remarks 1',
        'creationDateTime' => '2026-01-01T08:00:01',
        'modifiedDateTime' => '2026-01-01T12:00:01',
    ];
}

it('maps all fields from response', function () {
    // Act
    $dto = AbsenceTypeDto::fromResponse(absenceTypeData());

    // Assert
    expect($dto->id)->toBe('101')
        ->and($dto->code)->toBe('TYPE1')
        ->and($dto->name)->toBe('Type 1')
        ->and($dto->description)->toBe('Description 1')
        ->and($dto->active)->toBeTrue()
        ->and($dto->kind)->toBe(0)
        ->and($dto->kindName)->toBe('Kind 1')
        ->and($dto->priority)->toBe(2)
        ->and($dto->remarks)->toBe('Remarks 1')
        ->and($dto->createdAt?->toDateTimeString())->toBe('2026-01-01 08:00:01')
        ->and($dto->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($dto->customFields)->toBe([])
        ->and($dto->values)->not->toHaveKey('objid')
        ->and($dto->values['typeName'])->toBe('Type 1');
});

it('maps the active flag', function (string $active, bool $expected) {
    // Act & Assert
    expect(AbsenceTypeDto::fromResponse([...absenceTypeData(), 'active' => $active])->active)->toBe($expected);
})->with([
    ['1', true],
    ['0', false],
    ['Y', true],
    ['N', false],
]);

it('requires what every absence type has', function (string $member) {
    // Act & Assert
    AbsenceTypeDto::fromResponse(array_diff_key(absenceTypeData(), [$member => true]));
})->with(['objid', 'active', 'kind', 'priority'])->throws(InvalidResponseException::class);

it('rejects a value that does not fit the member', function (string $member, string $value) {
    // Act & Assert
    AbsenceTypeDto::fromResponse([...absenceTypeData(), $member => $value]);
})->with([
    'active' => ['active', 'maybe'],
    'kind' => ['kind', 'one'],
    'priority' => ['priority', '1.5'],
    'creation' => ['creationDateTime', 'yesterday'],
    'last change' => ['modifiedDateTime', 'yesterday'],
])->throws(InvalidResponseException::class);

it('sets the members Vertec may leave empty to null', function (array $data) {
    // Act
    $dto = AbsenceTypeDto::fromResponse($data);

    // Assert
    expect($dto->code)->toBeNull()
        ->and($dto->name)->toBeNull()
        ->and($dto->description)->toBeNull()
        ->and($dto->kindName)->toBeNull()
        ->and($dto->remarks)->toBeNull()
        ->and($dto->createdAt)->toBeNull()
        ->and($dto->modifiedAt)->toBeNull();
})->with([
    'absent' => [['objid' => '101', 'active' => '1', 'kind' => '0', 'priority' => '1']],
    'empty' => [['objid' => '101', 'active' => '1', 'kind' => '0', 'priority' => '1', 'code' => '', 'typeName' => '', 'description' => '', 'kindName' => '', 'remarks' => '', 'creationDateTime' => '', 'modifiedDateTime' => '']],
]);

it('maps the custom fields', function () {
    // Act
    $dto = AbsenceTypeDto::fromResponse([...absenceTypeData(), 'customFields' => ['Type_Approved' => 'Y', 'Type_Empty' => '']]);

    // Assert
    expect($dto->customFields)->toBe(['Type_Approved' => 'Y', 'Type_Empty' => null])
        ->and($dto->values)->not->toHaveKey('customFields');
});

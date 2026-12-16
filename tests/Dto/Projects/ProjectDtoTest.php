<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;

it('maps all fields from response', function () {
    // Act
    $dto = ProjectDto::fromResponse([
        'objid' => '1195',
        'code' => 'PROCESS CONSULTING',
        'regarding' => 'Prozessberatung',
        'description' => 'Beratung zu den Prozessen',
        'projectnumber' => '2026-017',
        'docPath' => 'P:\\Projekte\\2026-017',
        'projectmanager' => ['objref' => '301'],
        'managerAbbreviation' => 'MMU',
        'type' => ['objref' => '1003'],
        'typeName' => 'Produktiv',
        'active' => '1',
        'modifiedDateTime' => '2026-12-10T14:03:22',
    ]);

    // Assert
    expect($dto->id)->toBe('1195')
        ->and($dto->code)->toBe('PROCESS CONSULTING')
        ->and($dto->regarding)->toBe('Prozessberatung')
        ->and($dto->description)->toBe('Beratung zu den Prozessen')
        ->and($dto->projectNumber)->toBe('2026-017')
        ->and($dto->documentPath)->toBe('P:\\Projekte\\2026-017')
        ->and($dto->managerId)->toBe('301')
        ->and($dto->managerAbbreviation)->toBe('MMU')
        ->and($dto->typeId)->toBe('1003')
        ->and($dto->typeName)->toBe('Produktiv')
        ->and($dto->active)->toBeTrue()
        ->and($dto->modifiedAt?->toDateTimeString())->toBe('2026-12-10 14:03:22')
        ->and($dto->values)->not->toHaveKey('objid')
        ->and($dto->values['regarding'])->toBe('Prozessberatung');
});

it('maps the active flag', function (?string $active, ?bool $expected) {
    // Act & Assert
    expect(ProjectDto::fromResponse(['objid' => '1', 'active' => $active])->active)->toBe($expected);
})->with([
    ['1', true],
    ['0', false],
    ['Y', true],
    ['N', false],
    [null, null],
]);

it('requires the object id', function () {
    // Act & Assert
    ProjectDto::fromResponse(['code' => 'A']);
})->throws(InvalidResponseException::class, 'objid');

it('sets the members Vertec may leave empty to null', function (array $data) {
    // Act
    $dto = ProjectDto::fromResponse($data);

    // Assert
    expect($dto->code)->toBeNull()
        ->and($dto->regarding)->toBeNull()
        ->and($dto->description)->toBeNull()
        ->and($dto->projectNumber)->toBeNull()
        ->and($dto->documentPath)->toBeNull()
        ->and($dto->managerId)->toBeNull()
        ->and($dto->managerAbbreviation)->toBeNull()
        ->and($dto->modifiedAt)->toBeNull()
        ->and($dto->active)->toBeNull();
})->with([
    'absent' => [['objid' => '1195']],
    'empty' => [['objid' => '1195', 'code' => '', 'regarding' => '', 'description' => '', 'projectmanager' => ['objref' => ''], 'active' => '', 'modifiedDateTime' => '']],
]);

it('maps the custom fields', function () {
    // Act
    $dto = ProjectDto::fromResponse(['objid' => '1', 'code' => 'A', 'customFields' => ['Proj_Category' => 'Text', 'Proj_Leer' => '']]);

    // Assert
    expect($dto->customFields)->toBe(['Proj_Category' => 'Text', 'Proj_Leer' => null])
        ->and($dto->values)->toBe(['code' => 'A']);
});

it('reads the project manager whatever case Vertec returns the member name in', function () {
    // Act & Assert
    expect(ProjectDto::fromResponse(['objid' => '1', 'Projectmanager' => ['objref' => '301']])->managerId)->toBe('301');
});

it('rejects a last change that is not a point in time', function () {
    // Act & Assert
    ProjectDto::fromResponse(['objid' => '1', 'modifiedDateTime' => 'yesterday']);
})->throws(InvalidResponseException::class, 'modifiedDateTime');

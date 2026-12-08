<?php

use CodebarAg\Vertec\Dto\Projects\ProjectDto;

it('maps all fields from response', function () {
    $dto = ProjectDto::fromResponse([
        'objid' => '1195',
        'code' => 'PROCESS CONSULTING',
        'betreffend' => 'Prozessberatung',
        'aktiv' => '1',
    ]);

    expect($dto->id)->toBe('1195')
        ->and($dto->code)->toBe('PROCESS CONSULTING')
        ->and($dto->description)->toBe('Prozessberatung')
        ->and($dto->active)->toBeTrue()
        ->and($dto->values)->toBe(['code' => 'PROCESS CONSULTING', 'betreffend' => 'Prozessberatung', 'aktiv' => '1']);
});

it('maps the active flag', function (?string $aktiv, ?bool $expected) {
    expect(ProjectDto::fromResponse(['objid' => '1', 'aktiv' => $aktiv])->active)->toBe($expected);
})->with([
    ['1', true],
    ['0', false],
    ['Y', true],
    ['N', false],
    [null, null],
]);

it('sets optional fields to null when absent', function () {
    $dto = ProjectDto::fromResponse(['objid' => '1195']);

    expect($dto->code)->toBeNull()
        ->and($dto->description)->toBeNull()
        ->and($dto->active)->toBeNull();
});

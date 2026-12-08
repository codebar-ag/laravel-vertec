<?php

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;

it('maps all fields from response', function () {
    $dto = AbsenceDto::fromResponse([
        'objid' => '4712',
        'user' => ['objref' => '301'],
        'typelink' => ['objref' => '218'],
        'typeCode' => 'VAC',
        'typeName' => 'Ferien',
        'datum' => '2026-12-10',
        'bisDatum' => '2026-12-10',
        'minutenAbwesend' => '240',
        'aktiv' => '1',
    ]);

    expect($dto->id)->toBe('4712')
        ->and($dto->employeeId)->toBe('301')
        ->and($dto->typeId)->toBe('218')
        ->and($dto->typeCode)->toBe('VAC')
        ->and($dto->typeName)->toBe('Ferien')
        ->and($dto->active)->toBeTrue()
        ->and($dto->from)->toBe('2026-12-10')
        ->and($dto->to)->toBe('2026-12-10')
        ->and($dto->minutes)->toBe(240)
        ->and($dto->values)->not->toHaveKey('objid')
        ->and($dto->values['datum'])->toBe('2026-12-10');
});

it('has no minutes for an absence that covers whole days', function () {
    expect(AbsenceDto::fromResponse(['objid' => '4711', 'minutenAbwesend' => ''])->minutes)->toBeNull();
});

it('sets optional fields to null when absent', function () {
    $dto = AbsenceDto::fromResponse(['objid' => '4711', 'user' => '', 'typelink' => ['objref' => '']]);

    expect($dto->employeeId)->toBeNull()
        ->and($dto->typeId)->toBeNull()
        ->and($dto->typeCode)->toBeNull()
        ->and($dto->active)->toBeNull()
        ->and($dto->from)->toBeNull()
        ->and($dto->to)->toBeNull()
        ->and($dto->minutes)->toBeNull();
});

it('reads the employee from the German member name and from an object list', function () {
    $dto = AbsenceDto::fromResponse(['objid' => '4711', 'bearbeiter' => ['objlist' => ['objref' => '301']]]);

    expect($dto->employeeId)->toBe('301');
});

<?php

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
        'datum' => '2026-12-10',
        'aktiv' => '1',
    ], $overrides);
}

it('maps all fields from response', function () {
    $dto = AbsenceDto::fromResponse([
        'objid' => '4712',
        'user' => ['objref' => '301'],
        'typelink' => ['objref' => '218'],
        'typeCode' => 'VAC',
        'typeName' => 'Ferien',
        'datum' => '2026-12-10',
        'bisDatum' => '2026-12-11',
        'minutenAbwesend' => '240',
        'aktiv' => '1',
        'userAbbreviation' => 'MMU',
        'modifiedDateTime' => '2026-12-01T08:15:00',
    ]);

    expect($dto->id)->toBe('4712')
        ->and($dto->userId)->toBe('301')
        ->and($dto->userAbbreviation)->toBe('MMU')
        ->and($dto->modifiedAt?->toDateTimeString())->toBe('2026-12-01 08:15:00')
        ->and($dto->typeId)->toBe('218')
        ->and($dto->typeCode)->toBe('VAC')
        ->and($dto->typeName)->toBe('Ferien')
        ->and($dto->active)->toBeTrue()
        ->and($dto->from->toDateTimeString())->toBe('2026-12-10 00:00:00')
        ->and($dto->to?->toDateTimeString())->toBe('2026-12-11 00:00:00')
        ->and($dto->minutes)->toBe(240)
        ->and($dto->values)->not->toHaveKey('objid')
        ->and($dto->values['datum'])->toBe('2026-12-10');
});

it('sets the members Vertec may leave empty to null', function () {
    $dto = AbsenceDto::fromResponse(absenceData(['typelink' => ['objref' => ''], 'typeCode' => '', 'bisDatum' => '', 'minutenAbwesend' => '']));

    expect($dto->typeId)->toBeNull()
        ->and($dto->typeCode)->toBeNull()
        ->and($dto->typeName)->toBeNull()
        ->and($dto->to)->toBeNull()
        ->and($dto->minutes)->toBeNull();
});

it('maps the active flag', function (string $aktiv, bool $expected) {
    expect(AbsenceDto::fromResponse(absenceData(['aktiv' => $aktiv]))->active)->toBe($expected);
})->with([
    ['1', true],
    ['0', false],
    ['Y', true],
    ['N', false],
]);

it('reads the user from the German member name and from an object list', function () {
    $data = Arr::except(absenceData(['bearbeiter' => ['objlist' => ['objref' => '302']]]), 'user');

    expect(AbsenceDto::fromResponse($data)->userId)->toBe('302');
});

it('requires the members every absence has', function (string $key) {
    AbsenceDto::fromResponse(Arr::except(absenceData(), $key));
})->with(['objid', 'user', 'datum', 'aktiv'])->throws(InvalidResponseException::class);

it('rejects a value of the wrong type', function (string $key, string $value) {
    AbsenceDto::fromResponse(absenceData([$key => $value]));
})->with([
    ['datum', '10.12.2026'],
    ['bisDatum', 'tomorrow'],
    ['aktiv', 'maybe'],
    ['minutenAbwesend', 'many'],
])->throws(InvalidResponseException::class);

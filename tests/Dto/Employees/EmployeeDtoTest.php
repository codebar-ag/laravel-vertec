<?php

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;

it('maps all fields from response', function () {
    $dto = EmployeeDto::fromResponse([
        'objid' => '1206',
        'name' => 'Christoph Keller',
        'kuerzel' => 'CKE',
        'Total' => '12.50',
    ]);

    expect($dto->id)->toBe('1206')
        ->and($dto->name)->toBe('Christoph Keller')
        ->and($dto->abbreviation)->toBe('CKE')
        ->and($dto->values)->toBe(['name' => 'Christoph Keller', 'kuerzel' => 'CKE', 'Total' => '12.50']);
});

it('sets optional fields to null when absent', function () {
    $dto = EmployeeDto::fromResponse(['objid' => '1206']);

    expect($dto->name)->toBeNull()
        ->and($dto->abbreviation)->toBeNull()
        ->and($dto->values)->toBe([]);
});

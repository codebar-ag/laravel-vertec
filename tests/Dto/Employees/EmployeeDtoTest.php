<?php

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;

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

it('requires the object id', function () {
    EmployeeDto::fromResponse(['name' => 'Christoph Keller']);
})->throws(InvalidResponseException::class, 'objid');

it('sets the members Vertec may leave empty to null', function () {
    $dto = EmployeeDto::fromResponse(['objid' => '1206', 'kuerzel' => '']);

    expect($dto->name)->toBeNull()
        ->and($dto->abbreviation)->toBeNull()
        ->and($dto->values)->toBe(['kuerzel' => '']);
});

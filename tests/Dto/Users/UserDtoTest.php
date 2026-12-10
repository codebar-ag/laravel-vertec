<?php

use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;

it('maps all fields from response', function () {
    $dto = UserDto::fromResponse([
        'objid' => '1206',
        'name' => 'Christoph Keller',
        'abbreviation' => 'CKE',
        'Total' => '12.50',
    ]);

    expect($dto->id)->toBe('1206')
        ->and($dto->name)->toBe('Christoph Keller')
        ->and($dto->abbreviation)->toBe('CKE')
        ->and($dto->values)->toBe(['name' => 'Christoph Keller', 'abbreviation' => 'CKE', 'Total' => '12.50']);
});

it('requires the object id', function () {
    UserDto::fromResponse(['name' => 'Christoph Keller']);
})->throws(InvalidResponseException::class, 'objid');

it('sets the members Vertec may leave empty to null', function () {
    $dto = UserDto::fromResponse(['objid' => '1206', 'abbreviation' => '']);

    expect($dto->name)->toBeNull()
        ->and($dto->abbreviation)->toBeNull()
        ->and($dto->values)->toBe(['abbreviation' => '']);
});

<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;

it('maps all fields from response', function () {
    // Act
    $dto = UserDto::fromResponse([
        'objid' => '1206',
        'name' => 'Max Mustermann',
        'abbreviation' => 'MMU',
        'correspondenceEmail' => 'max.mustermann@example.com',
        'Total' => '12.50',
    ]);

    // Assert
    expect($dto->id)->toBe('1206')
        ->and($dto->name)->toBe('Max Mustermann')
        ->and($dto->abbreviation)->toBe('MMU')
        ->and($dto->email)->toBe('max.mustermann@example.com')
        ->and($dto->values)->toBe(['name' => 'Max Mustermann', 'abbreviation' => 'MMU', 'correspondenceEmail' => 'max.mustermann@example.com', 'Total' => '12.50']);
});

it('requires the object id', function () {
    // Act & Assert
    UserDto::fromResponse(['name' => 'Max Mustermann']);
})->throws(InvalidResponseException::class, 'objid');

it('sets the members Vertec may leave empty to null', function () {
    // Act
    $dto = UserDto::fromResponse(['objid' => '1206', 'abbreviation' => '', 'correspondenceEmail' => '']);

    // Assert
    expect($dto->name)->toBeNull()
        ->and($dto->abbreviation)->toBeNull()
        ->and($dto->email)->toBeNull()
        ->and($dto->values)->toBe(['abbreviation' => '', 'correspondenceEmail' => '']);
});

<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Users\UserResponse;

it('can get users', function () {
    // Act
    $response = Vertec::getUsers();

    // Assert
    expect($response)->toBeInstanceOf(UserResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(UserDto::class);
})->group('live');

it('can filter users', function () {
    // Act
    $response = Vertec::getUsers(new GetUsersDto(active: true));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->not->toBeEmpty();
})->group('live');

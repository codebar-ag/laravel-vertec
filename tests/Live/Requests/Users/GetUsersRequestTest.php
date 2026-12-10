<?php

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Users\UserResponse;

it('can get users', function () {
    $response = Vertec::getUsers();

    expect($response)->toBeInstanceOf(UserResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(UserDto::class);
})->group('live');

it('can filter users', function () {
    $response = Vertec::getUsers(new GetUsersDto(active: true));

    expect($response->error())->toBeNull()
        ->and($response->dto())->not->toBeEmpty();
})->group('live');

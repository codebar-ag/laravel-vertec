<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\MockClient;

it('collectionFromResponse returns an array of UserDto on success', function () {
    // Arrange
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetUsersRequest::class => new VertecFixture('Users/get-users'),
    ]));

    // Act
    $response = UserResponse::collectionFromResponse($connector->send(new GetUsersRequest));

    // Assert
    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(2)
        ->and($response->dto()[0])->toBeInstanceOf(UserDto::class)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->name)->toBe('User 1')
        ->and($response->dto()[0]->abbreviation)->toBeNull()
        ->and($response->dto()[0]->email)->toBeNull()
        ->and($response->dto()[1]->abbreviation)->toBe('E2')
        ->and($response->dto()[1]->email)->toBe('user2@example.com');
});

it('returns null dto on failure', function () {
    // Arrange
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetUsersRequest::class => new VertecFixture('Errors/unauthorized'),
    ]));

    // Act
    $response = UserResponse::collectionFromResponse($connector->send(new GetUsersRequest));

    // Assert
    expect($response->failed())->toBeTrue()
        ->and($response->status())->toBe(401)
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe('Invalid API token specified');
});

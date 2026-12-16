<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function usersAnswer(string $name): MockResponse
{
    return MockResponse::make(
        '<Envelope><Body><QueryResponse><ProjectUser><objid>1</objid><name>'.$name.'</name></ProjectUser></QueryResponse></Body></Envelope>',
    );
}

function connectorThatAnswers(MockResponse|VertecFixture ...$answers): VertecConnector
{
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient(array_values($answers)));

    return $connector;
}

it('answers the same request from the cache', function () {
    // Arrange
    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));

    // Act
    $first = $connector->getUsers();
    $second = $connector->getUsers();

    // Assert
    expect($first->dto()[0]->name)->toBe('First')
        ->and($second->dto()[0]->name)->toBe('First');

    $connector->getMockClient()->assertSentCount(1);
});

it('shares the cache between connectors', function () {
    // Arrange
    connectorThatAnswers(usersAnswer('First'))->getUsers();
    $connector = connectorThatAnswers(usersAnswer('Second'));

    // Act
    $response = $connector->getUsers();

    // Assert
    expect($response->dto()[0]->name)->toBe('First');

    $connector->getMockClient()->assertNothingSent();
});

it('asks Vertec again for another filter', function () {
    // Arrange
    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));

    // Act
    $connector->getUsers();
    $response = $connector->getUsers(new GetUsersDto(active: true));

    // Assert
    expect($response->dto()[0]->name)->toBe('Second');

    $connector->getMockClient()->assertSentCount(2);
});

it('asks Vertec again for another api token', function () {
    // Arrange
    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));
    $connector->getUsers();

    config()->set('vertec.api_token', 'another-fake-token');

    // Act
    $response = (new VertecConnector)->withMockClient($connector->getMockClient())->getUsers();

    // Assert
    expect($response->dto()[0]->name)->toBe('Second');
});

it('asks Vertec again once the lifetime is over', function () {
    // Arrange
    config()->set('vertec.cache_lifetime', 120);

    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'), usersAnswer('Third'));
    $connector->getUsers();

    // Act
    $this->travel(119)->seconds();
    $withinTheLifetime = $connector->getUsers();

    $this->travel(2)->seconds();
    $afterTheLifetime = $connector->getUsers();

    // Assert
    expect($withinTheLifetime->dto()[0]->name)->toBe('First')
        ->and($afterTheLifetime->dto()[0]->name)->toBe('Second');
});

it('does not cache with a lifetime of 0', function (int|string $lifetime) {
    // Arrange
    config()->set('vertec.cache_lifetime', $lifetime);

    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));

    // Act
    $connector->getUsers();
    $response = $connector->getUsers();

    // Assert
    expect($response->dto()[0]->name)->toBe('Second');

    $connector->getMockClient()->assertSentCount(2);
})->with([0, '0']);

it('reads the lifetime of the cache from the config', function (mixed $configured, int $seconds) {
    // Arrange
    config()->set('vertec.cache_lifetime', $configured);

    // Act & Assert
    expect((new GetUsersRequest)->cacheExpiryInSeconds())->toBe($seconds);
})->with([
    'number' => [300, 300],
    'text of a number' => ['300', 300],
    'zero' => [0, 0],
    'nothing' => [null, 60],
    'empty' => ['', 60],
    'no number' => ['abc', 60],
    'below zero' => [-5, 60],
]);

it('keeps the answers in the configured cache store', function () {
    // Arrange
    config()->set('cache.stores.vertec', ['driver' => 'array']);
    config()->set('vertec.cache_store', 'vertec');

    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));
    $connector->getUsers();

    // Act
    config()->set('vertec.cache_store', null);
    $fromTheDefaultStore = $connector->getUsers();

    config()->set('vertec.cache_store', 'vertec');
    $fromTheConfiguredStore = $connector->getUsers();

    // Assert
    expect($fromTheDefaultStore->dto()[0]->name)->toBe('Second')
        ->and($fromTheConfiguredStore->dto()[0]->name)->toBe('First');
});

it('does not cache an answer that has failed', function (MockResponse|VertecFixture $failure) {
    // Arrange
    $connector = connectorThatAnswers($failure, usersAnswer('Second'));

    // Act
    $failed = $connector->getUsers();
    $response = $connector->getUsers();

    // Assert
    expect($failed->failed())->toBeTrue()
        ->and($response->dto()[0]->name)->toBe('Second');
})->with([
    'fault with http 200' => [fn () => new VertecFixture('Errors/fault')],
    'invalid api token' => [fn () => new VertecFixture('Errors/unauthorized')],
    'body that is not xml' => [fn () => MockResponse::make('<html>', 200)],
]);

it('asks Vertec again and renews the cache when the cache is invalidated', function () {
    // Arrange
    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));
    $connector->getUsers();

    // Act
    $renewed = UserResponse::collectionFromResponse($connector->send((new GetUsersRequest)->invalidateCache()));
    $cached = $connector->getUsers();

    // Assert
    expect($renewed->dto()[0]->name)->toBe('Second')
        ->and($cached->dto()[0]->name)->toBe('Second');
});

it('asks Vertec without the cache when caching is disabled', function () {
    // Arrange
    $connector = connectorThatAnswers(usersAnswer('First'), usersAnswer('Second'));
    $connector->getUsers();

    // Act
    $response = UserResponse::collectionFromResponse($connector->send((new GetUsersRequest)->disableCaching()));

    // Assert
    expect($response->dto()[0]->name)->toBe('Second');
});

<?php

declare(strict_types=1);

use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\VertecConnector;
use GuzzleHttp\RequestOptions;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('uses the configured url as base url', function () {
    // Arrange
    config()->set('vertec.url', 'https://vertec.test/');

    // Act & Assert
    expect((new VertecConnector)->resolveBaseUrl())->toBe('https://vertec.test');
});

it('authenticates with the configured api token', function () {
    // Arrange
    config()->set('vertec.api_token', 'fake-token');

    // Act
    $authenticator = (new VertecConnector)->getAuthenticator();

    // Assert
    expect($authenticator)->toBeInstanceOf(TokenAuthenticator::class)
        ->and($authenticator->token)->toBe('fake-token');
});

it('waits 30 seconds when no timeout is configured', function () {
    // Act & Assert
    expect((new VertecConnector)->getConnectTimeout())->toBe(30.0)
        ->and((new VertecConnector)->getRequestTimeout())->toBe(30.0);
});

it('sends the configured timeouts with a request', function () {
    // Arrange
    config()->set('vertec.connect_timeout', '5');
    config()->set('vertec.request_timeout', 120);

    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([MockResponse::make('<Envelope/>')]));

    // Act
    $config = $connector->createPendingRequest(new GetUsersRequest)->config();

    // Assert
    expect($config->get(RequestOptions::CONNECT_TIMEOUT))->toBe(5.0)
        ->and($config->get(RequestOptions::TIMEOUT))->toBe(120.0);
});

it('falls back to the default for a timeout that is not a number above zero', function (mixed $value) {
    // Arrange
    config()->set('vertec.connect_timeout', $value);
    config()->set('vertec.request_timeout', $value);

    // Act & Assert
    expect((new VertecConnector)->getConnectTimeout())->toBe(30.0)
        ->and((new VertecConnector)->getRequestTimeout())->toBe(30.0);
})->with([null, '', 'abc', 0, -5]);

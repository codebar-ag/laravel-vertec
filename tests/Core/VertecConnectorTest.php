<?php

use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Auth\TokenAuthenticator;

it('uses the configured url as base url', function () {
    config()->set('vertec.url', 'https://vertec.test/');

    expect((new VertecConnector)->resolveBaseUrl())->toBe('https://vertec.test');
});

it('authenticates with the configured api token', function () {
    config()->set('vertec.api_token', 'fake-token');

    $authenticator = (new VertecConnector)->getAuthenticator();

    expect($authenticator)->toBeInstanceOf(TokenAuthenticator::class)
        ->and($authenticator->token)->toBe('fake-token');
});

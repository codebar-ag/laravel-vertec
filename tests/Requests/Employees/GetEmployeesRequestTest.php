<?php

use CodebarAg\Vertec\Requests\Employees\GetEmployeesRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    expect((new GetEmployeesRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    expect((new GetEmployeesRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    expect((string) (new GetEmployeesRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projektbearbeiter</ocl></Selection>'
        .'<Resultdef><member>name</member><member>kuerzel</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    Saloon::fake([
        GetEmployeesRequest::class => new VertecFixture('Employees/get-employees'),
    ]);

    $connector = new VertecConnector;
    $response = $connector->send(new GetEmployeesRequest);

    Saloon::assertSent(GetEmployeesRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

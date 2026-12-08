<?php

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Requests\Employees\GetEmployeesRequest;
use CodebarAg\Vertec\Responses\Employees\EmployeeResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\MockClient;

it('collectionFromResponse returns an array of EmployeeDto on success', function () {
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetEmployeesRequest::class => new VertecFixture('Employees/get-employees'),
    ]));

    $response = EmployeeResponse::collectionFromResponse($connector->send(new GetEmployeesRequest));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(3)
        ->and($response->dto()[0])->toBeInstanceOf(EmployeeDto::class)
        ->and($response->dto()[0]->id)->toBe('542')
        ->and($response->dto()[0]->name)->toBe('Employee 1')
        ->and($response->dto()[0]->abbreviation)->toBeNull()
        ->and($response->dto()[1]->abbreviation)->toBe('E2');
});

it('returns null dto on failure', function () {
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetEmployeesRequest::class => new VertecFixture('Errors/unauthorized'),
    ]));

    $response = EmployeeResponse::collectionFromResponse($connector->send(new GetEmployeesRequest));

    expect($response->failed())->toBeTrue()
        ->and($response->status())->toBe(401)
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe('Invalid API token specified');
});

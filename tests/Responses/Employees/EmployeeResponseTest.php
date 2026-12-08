<?php

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Requests\Employees\GetEmployeesRequest;
use CodebarAg\Vertec\Responses\Employees\EmployeeResponse;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('collectionFromResponse returns an array of EmployeeDto on success', function () {
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetEmployeesRequest::class => MockResponse::fixture('Employees/get-employees'),
    ]));

    $response = EmployeeResponse::collectionFromResponse($connector->send(new GetEmployeesRequest));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(2)
        ->and($response->dto()[0])->toBeInstanceOf(EmployeeDto::class)
        ->and($response->dto()[0]->id)->toBe('1206')
        ->and($response->dto()[0]->name)->toBe('Christoph Keller')
        ->and($response->dto()[1]->abbreviation)->toBe('JFE');
});

it('returns null dto on failure', function () {
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([
        GetEmployeesRequest::class => MockResponse::make('Unauthorized', 401),
    ]));

    $response = EmployeeResponse::collectionFromResponse($connector->send(new GetEmployeesRequest));

    expect($response->failed())->toBeTrue()
        ->and($response->status())->toBe(401)
        ->and($response->dto())->toBeNull();
});

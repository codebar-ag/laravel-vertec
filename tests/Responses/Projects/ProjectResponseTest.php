<?php

use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\Fixture;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function projectResponse(MockResponse|Fixture $mock): ProjectResponse
{
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([GetProjectsRequest::class => $mock]));

    return ProjectResponse::collectionFromResponse($connector->send(new GetProjectsRequest));
}

it('collectionFromResponse returns an array of ProjectDto on success', function () {
    $response = projectResponse(MockResponse::fixture('Projects/get-projects'));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(2)
        ->and($response->dto()[0])->toBeInstanceOf(ProjectDto::class)
        ->and($response->dto()[0]->id)->toBe('1195')
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->dto()[1]->code)->toBe('JOB MANAGEMENT')
        ->and($response->error())->toBeNull();
});

it('returns an empty array when Vertec returns no objects', function () {
    $response = projectResponse(MockResponse::make('<Envelope><Body><QueryResponse/></Body></Envelope>', 200));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBe([]);
});

it('returns null dto on failure', function (MockResponse $mock, int $status, string $error) {
    $response = projectResponse($mock);

    expect($response->successful())->toBeFalse()
        ->and($response->failed())->toBeTrue()
        ->and($response->status())->toBe($status)
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe($error);
})->with([
    'fault with http 200' => [fn () => MockResponse::make('<Envelope><Body><Fault><faultcode>Client</faultcode><faultstring>Invalid OCL</faultstring></Fault></Body></Envelope>', 200), 200, 'Client Invalid OCL'],
    'http error' => [fn () => MockResponse::make('Unauthorized', 401), 401, 'Unauthorized'],
    'body that is not xml' => [fn () => MockResponse::make('<html>', 200), 200, '<html>'],
]);

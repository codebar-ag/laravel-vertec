<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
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
    // Act
    $response = projectResponse(new VertecFixture('Projects/get-projects'));

    // Assert
    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(3)
        ->and($response->dto()[0])->toBeInstanceOf(ProjectDto::class)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->dto()[1]->code)->toBe('PROJECT-2')
        ->and($response->dto()[0]->regarding)->toBe('Project 1')
        ->and($response->dto()[0]->description)->toBe('Description 1')
        ->and($response->dto()[0]->projectNumber)->toBeNull()
        ->and($response->dto()[0]->documentPath)->toBe('P:\\Projects\\1')
        ->and($response->dto()[0]->managerId)->toBe('102')
        ->and($response->dto()[0]->managerAbbreviation)->toBe('E1')
        ->and($response->dto()[0]->typeId)->toBe('103')
        ->and($response->dto()[0]->typeName)->toBe('Type 1')
        ->and($response->dto()[0]->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($response->dto()[1]->regarding)->toBeNull()
        ->and($response->error())->toBeNull();
});

it('returns an empty array when Vertec returns no objects', function () {
    // Act
    $response = projectResponse(MockResponse::make('<Envelope><Body><QueryResponse/></Body></Envelope>', 200));

    // Assert
    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBe([]);
});

it('returns null dto on failure', function (MockResponse|Fixture $mock, int $status, string $error) {
    // Act
    $response = projectResponse($mock);

    // Assert
    expect($response->successful())->toBeFalse()
        ->and($response->failed())->toBeTrue()
        ->and($response->status())->toBe($status)
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe($error);
})->with([
    'fault with http 200' => [fn () => new VertecFixture('Errors/fault'), 200, 'Client Error(s) in XML input Error: no member named doesnotexist in class Project on line 1 col 144'],
    'invalid api token' => [fn () => new VertecFixture('Errors/unauthorized'), 401, 'Invalid API token specified'],
    'body that is not xml' => [fn () => MockResponse::make('<html>', 200), 200, '<html>'],
]);

it('returns the custom fields that were asked for by their name', function () {
    // Arrange
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([GetProjectsRequest::class => MockResponse::make(
        '<Envelope><Body><QueryResponse>'
        .'<Project><objid>1</objid><code>A</code><customField0>Text</customField0><customField1/></Project>'
        .'<Project><objid>2</objid><code>B</code><customField0/><customField1>P:\B</customField1></Project>'
        .'</QueryResponse></Body></Envelope>',
        200,
    )]));

    // Act
    $response = ProjectResponse::collectionFromResponse($connector->send(new GetProjectsRequest(
        new GetProjectsDto(customFields: ['Proj_Category', 'Proj Pfad']),
    )));

    // Assert
    expect($response->dto()[0]->customFields)->toBe(['Proj_Category' => 'Text', 'Proj Pfad' => null])
        ->and($response->dto()[1]->customFields)->toBe(['Proj_Category' => null, 'Proj Pfad' => 'P:\B'])
        ->and($response->dto()[0]->values)->toBe(['code' => 'A']);
});

it('has no custom fields when none were asked for', function () {
    // Act & Assert
    expect(projectResponse(new VertecFixture('Projects/get-projects'))->dto()[0]->customFields)->toBe([]);
});

<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

/*
 * The fixtures in "German" are recorded from a Vertec instance that names its model in German.
 * It answers with the German names, whether it is asked in German (vertec.language "de") or in English.
 * "composer fixtures:record" leaves them alone, as it records from an instance that answers in English.
 */

function germanAnswer(Request $request, string $fixture): Response
{
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([$request::class => new VertecFixture('German/'.$fixture)]));

    return $connector->send($request);
}

beforeEach(function () {
    config()->set('vertec.language', 'de');
});

it('reads users from an instance that answers with German names', function () {
    // Act
    $response = UserResponse::collectionFromResponse(germanAnswer(new GetUsersRequest(new GetUsersDto(limit: 3)), 'get-users'));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toHaveCount(3)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->name)->toBe('User 1')
        ->and($response->dto()[0]->abbreviation)->toBe('E1')
        ->and($response->dto()[0]->email)->toBe('user1@example.com')
        ->and($response->dto()[0]->values)->toHaveKeys(['name', 'abbreviation', 'correspondenceEmail'])->not->toHaveKey('kuerzel')->not->toHaveKey('briefEmail');
});

it('reads projects from an instance that answers with German names', function () {
    // Act
    $response = ProjectResponse::collectionFromResponse(germanAnswer(new GetProjectsRequest(new GetProjectsDto(limit: 3)), 'get-projects'));

    $project = $response->dto()[0] ?? null;

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toHaveCount(3)
        ->and($project?->id)->toBe('101')
        ->and($project?->code)->toBe('PROJECT-1')
        ->and($project?->regarding)->toBe('Project 1')
        ->and($project?->description)->toBe('Description 1')
        ->and($project?->projectNumber)->toBeNull()
        ->and($project?->documentPath)->toBe('P:\\Projects\\1')
        ->and($project?->managerId)->toBe('102')
        ->and($project?->managerAbbreviation)->toBe('E1')
        ->and($project?->typeId)->toBe('103')
        ->and($project?->typeName)->toBe('Type 1')
        ->and($project?->active)->toBeFalse()
        ->and($project?->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($project?->values)->toHaveKeys(['regarding', 'docPath', 'projectmanager'])->not->toHaveKey('betreffend');
});

it('reads absences from an instance that answers with German names', function () {
    // Act
    $response = AbsenceResponse::collectionFromResponse(germanAnswer(new GetAbsencesRequest(new GetAbsencesDto(limit: 3)), 'get-absences'));

    $absence = $response->dto()[0] ?? null;

    // Assert
    // The recorded absences belong to a group of users, so they have no user id.
    expect($response->error())->toBeNull()
        ->and($response->dto())->toHaveCount(3)
        ->and($absence?->id)->toBe('101')
        ->and($absence?->userId)->toBeNull()
        ->and($absence?->userAbbreviation)->toBeNull()
        ->and($absence?->typeId)->toBe('102')
        ->and($absence?->typeCode)->toBe('TYPE1')
        ->and($absence?->from->toDateString())->toBe('2026-01-01')
        ->and($absence?->to?->toDateString())->toBe('2026-01-11')
        ->and($absence?->minutes)->toBeNull()
        ->and($absence?->active)->toBeTrue()
        ->and($absence?->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($absence?->values)->toHaveKeys(['user', 'entryDate', 'endDate'])->not->toHaveKey('bearbeiter');
});

it('reads the German names when it asked in English', function () {
    // Arrange
    config()->set('vertec.language', 'en');

    // Act
    $response = UserResponse::collectionFromResponse(germanAnswer(new GetUsersRequest(new GetUsersDto(limit: 3)), 'get-users'));

    // Assert
    expect($response->dto()[0]->abbreviation)->toBe('E1');
});

it('tells the German names apart from the English ones whatever their case', function () {
    // Arrange
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([GetUsersRequest::class => MockResponse::make(
        '<Envelope><Body><QueryResponse><Projektbearbeiter><objid>1</objid><KUERZEL>E1</KUERZEL><name>User 1</name></Projektbearbeiter></QueryResponse></Body></Envelope>'
    )]));

    // Act
    $response = UserResponse::collectionFromResponse($connector->send(new GetUsersRequest));

    // Assert
    expect($response->dto()[0]->abbreviation)->toBe('E1');
});

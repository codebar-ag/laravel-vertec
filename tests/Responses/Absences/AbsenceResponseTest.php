<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Faking\Fixture;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function absenceResponse(MockResponse|Fixture $mock): AbsenceResponse
{
    $connector = new VertecConnector;
    $connector->withMockClient(new MockClient([GetAbsencesRequest::class => $mock]));

    return AbsenceResponse::collectionFromResponse($connector->send(new GetAbsencesRequest));
}

it('collectionFromResponse returns an array of AbsenceDto on success', function () {
    // Act
    $response = absenceResponse(new VertecFixture('Absences/get-absences'));

    // Assert
    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(2)
        ->and($response->dto()[0])->toBeInstanceOf(AbsenceDto::class)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->userId)->toBe('103')
        ->and($response->dto()[0]->userAbbreviation)->toBe('E1')
        ->and($response->dto()[0]->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($response->dto()[0]->typeId)->toBe('102')
        ->and($response->dto()[0]->typeCode)->toBe('TYPE1')
        ->and($response->dto()[0]->typeName)->toBe('Type 1')
        ->and($response->dto()[0]->from->toDateString())->toBe('2026-01-01')
        ->and($response->dto()[0]->to?->toDateString())->toBe('2026-01-11')
        ->and($response->dto()[0]->minutes)->toBeNull()
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->error())->toBeNull();
});

it('leaves the end date and the type empty when Vertec has none', function () {
    // Act
    // An absence as Vertec returned it when the fixture still held one without an end date and a type.
    $absence = absenceResponse(MockResponse::make(
        '<Envelope><Body><QueryResponse><Absence>'
        .'<objid>1004</objid><active>1</active><user><objref>1001</objref></user>'
        .'<endDate/><entryDate>2026-01-05</entryDate><minutesAbsent/>'
        .'<typelink><objref/></typelink><typeCode/><typeName/><userAbbreviation>E1</userAbbreviation><userIsUser>Y</userIsUser>'
        .'</Absence></QueryResponse></Body></Envelope>',
        200,
    ))->dto()[0];

    // Assert
    expect($absence->from->toDateString())->toBe('2026-01-05')
        ->and($absence->to)->toBeNull()
        ->and($absence->typeId)->toBeNull()
        ->and($absence->typeCode)->toBeNull()
        ->and($absence->typeName)->toBeNull();
});

it('has no user for an absence that belongs to a group', function () {
    // Act
    $absence = absenceResponse(MockResponse::make(
        '<Envelope><Body><QueryResponse><Absence>'
        .'<objid>2334</objid><active>1</active><user><objref>77</objref></user>'
        .'<endDate/><entryDate>2026-01-05</entryDate><minutesAbsent/>'
        .'<typelink><objref>1002</objref></typelink><typeCode>VAC</typeCode><typeName>Ferien</typeName><userAbbreviation/><userIsUser>N</userIsUser>'
        .'</Absence></QueryResponse></Body></Envelope>',
        200,
    ))->dto()[0];

    // Assert
    expect($absence->userId)->toBeNull()
        ->and($absence->userAbbreviation)->toBeNull()
        ->and($absence->groupId)->toBe('77');
});

it('returns an empty array when Vertec returns no objects', function () {
    // Act
    $response = absenceResponse(MockResponse::make('<Envelope><Body><QueryResponse/></Body></Envelope>', 200));

    // Assert
    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBe([]);
});

it('returns null dto on failure', function () {
    // Act
    $response = absenceResponse(new VertecFixture('Errors/fault'));

    // Assert
    expect($response->failed())->toBeTrue()
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe('Client Error(s) in XML input Error: no member named doesnotexist in class Project on line 1 col 144');
});

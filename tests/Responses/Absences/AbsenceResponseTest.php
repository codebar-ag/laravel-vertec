<?php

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
    $response = absenceResponse(new VertecFixture('Absences/get-absences'));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(3)
        ->and($response->dto()[0])->toBeInstanceOf(AbsenceDto::class)
        ->and($response->dto()[0]->id)->toBe('1871')
        ->and($response->dto()[0]->employeeId)->toBe('1958')
        ->and($response->dto()[0]->typeId)->toBe('218')
        ->and($response->dto()[0]->typeCode)->toBe('VAC')
        ->and($response->dto()[0]->typeName)->toBe('Ferien')
        ->and($response->dto()[0]->from->toDateString())->toBe('2026-11-05')
        ->and($response->dto()[0]->to?->toDateString())->toBe('2026-11-11')
        ->and($response->dto()[0]->minutes)->toBeNull()
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->error())->toBeNull();
});

it('leaves the end date and the type empty when Vertec has none', function () {
    $absence = absenceResponse(new VertecFixture('Absences/get-absences'))->dto()[2];

    expect($absence->from->toDateString())->toBe('2027-02-23')
        ->and($absence->to)->toBeNull()
        ->and($absence->typeId)->toBeNull()
        ->and($absence->typeCode)->toBeNull()
        ->and($absence->typeName)->toBeNull();
});

it('returns an empty array when Vertec returns no objects', function () {
    $response = absenceResponse(MockResponse::make('<Envelope><Body><QueryResponse/></Body></Envelope>', 200));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBe([]);
});

it('returns null dto on failure', function () {
    $response = absenceResponse(new VertecFixture('Errors/fault'));

    expect($response->failed())->toBeTrue()
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe('Client Error(s) in XML input Error: no member named doesnotexist in class Project on line 1 col 144');
});

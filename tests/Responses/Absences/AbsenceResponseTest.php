<?php

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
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
    $response = absenceResponse(MockResponse::fixture('Absences/get-absences'));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()->toHaveCount(2)
        ->and($response->dto()[0])->toBeInstanceOf(AbsenceDto::class)
        ->and($response->dto()[0]->id)->toBe('4711')
        ->and($response->dto()[0]->employeeId)->toBe('300')
        ->and($response->dto()[0]->from)->toBe('2026-12-21')
        ->and($response->dto()[0]->to)->toBe('2026-12-31')
        ->and($response->dto()[0]->minutes)->toBeNull()
        ->and($response->dto()[1]->minutes)->toBe(240)
        ->and($response->error())->toBeNull();
});

it('returns an empty array when Vertec returns no objects', function () {
    $response = absenceResponse(MockResponse::make('<Envelope><Body><QueryResponse/></Body></Envelope>', 200));

    expect($response->successful())->toBeTrue()
        ->and($response->dto())->toBe([]);
});

it('returns null dto on failure', function () {
    $response = absenceResponse(MockResponse::make('<Envelope><Body><Fault><faultcode>Client</faultcode><faultstring>Invalid OCL</faultstring></Fault></Body></Envelope>', 200));

    expect($response->failed())->toBeTrue()
        ->and($response->dto())->toBeNull()
        ->and($response->error())->toBe('Client Invalid OCL');
});

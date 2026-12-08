<?php

use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    expect((new GetAbsencesRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    expect((new GetAbsencesRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    expect((string) (new GetAbsencesRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>abwesenheit</ocl></Selection>'
        .'<Resultdef>'
        .'<member>bearbeiter</member><member>typLink</member><member>datum</member><member>bisDatum</member><member>minutenAbwesend</member><member>aktiv</member>'
        .'<expression><alias>typeCode</alias><ocl>typLink.code</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>typLink.asString</ocl></expression>'
        .'</Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    Saloon::fake([
        GetAbsencesRequest::class => new VertecFixture('Absences/get-absences'),
    ]);

    $connector = new VertecConnector;
    $response = $connector->send(new GetAbsencesRequest);

    Saloon::assertSent(GetAbsencesRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

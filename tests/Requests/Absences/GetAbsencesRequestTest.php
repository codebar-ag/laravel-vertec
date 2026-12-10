<?php

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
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
        .'<member>bearbeiter</member><member>typLink</member><member>datum</member><member>bisDatum</member><member>minutenAbwesend</member><member>aktiv</member><member>modifiedDateTime</member>'
        .'<expression><alias>typeCode</alias><ocl>typLink.code</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>typLink.asString</ocl></expression>'
        .'<expression><alias>userAbbreviation</alias><ocl>if bearbeiter.oclIsKindOf(Projektbearbeiter) then bearbeiter.oclAsType(Projektbearbeiter).kuerzel else &apos;&apos; endif</ocl></expression>'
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

it('filters the absences', function (GetAbsencesDto $filter, string $ocl) {
    expect((string) (new GetAbsencesRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetAbsencesDto, 'abwesenheit'],
    'user' => [fn () => new GetAbsencesDto(userId: '1958'), 'abwesenheit->select((bearbeiter.objid = 1958))'],
    'from' => [fn () => new GetAbsencesDto(from: new DateTimeImmutable('2026-12-01')), "abwesenheit->select(((bisDatum >= encodeDate(2026,12,1)) or ((bisDatum.asString = '') and (datum >= encodeDate(2026,12,1)))))"],
    'to' => [fn () => new GetAbsencesDto(to: new DateTimeImmutable('2026-12-31')), 'abwesenheit->select((datum <= encodeDate(2026,12,31)))'],
    'type' => [fn () => new GetAbsencesDto(typeCode: 'VAC'), "abwesenheit->select((typLink.code = 'VAC'))"],
    'inactive' => [fn () => new GetAbsencesDto(active: false), 'abwesenheit->select((not aktiv))'],
    'user and active' => [fn () => new GetAbsencesDto(userId: '1958', active: true), 'abwesenheit->select((bearbeiter.objid = 1958) and (aktiv))'],
]);

it('rejects a filter value that would change the query', function () {
    (new GetAbsencesRequest(new GetAbsencesDto(userId: '1958 or true')))->body();
})->throws(InvalidArgumentException::class);

it('asks for custom fields after its own expressions', function () {
    $request = new GetAbsencesRequest(
        new GetAbsencesDto(customFields: ['Abw_Bemerkung'])
    );

    expect((string) $request->body())->toContain(
        '<expression><alias>typeName</alias><ocl>typLink.asString</ocl></expression>'
        .'<expression><alias>userAbbreviation</alias><ocl>if bearbeiter.oclIsKindOf(Projektbearbeiter) then bearbeiter.oclAsType(Projektbearbeiter).kuerzel else &apos;&apos; endif</ocl></expression>'
        .'<expression><alias>customField0</alias><ocl>zusatzfeldAsString(&apos;Abw_Bemerkung&apos;)</ocl></expression>'
        .'</Resultdef>'
    );
});

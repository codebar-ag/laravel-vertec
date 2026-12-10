<?php

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    expect((new GetProjectsRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    expect((new GetProjectsRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    expect((string) (new GetProjectsRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projekt</ocl></Selection>'
        .'<Resultdef><member>code</member><member>betreffend</member><member>beschrieb</member><member>projektnummer</member><member>dokPfad</member><member>projektleiter</member><member>aktiv</member><member>modifiedDateTime</member>'
        .'<expression><alias>managerAbbreviation</alias><ocl>projektleiter.kuerzel</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    Saloon::fake([
        GetProjectsRequest::class => new VertecFixture('Projects/get-projects'),
    ]);

    $connector = new VertecConnector;
    $response = $connector->send(new GetProjectsRequest);

    Saloon::assertSent(GetProjectsRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

it('filters the projects', function (GetProjectsDto $filter, string $ocl) {
    expect((string) (new GetProjectsRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetProjectsDto, 'projekt'],
    'active' => [fn () => new GetProjectsDto(active: true), 'projekt->select((aktiv))'],
    'inactive' => [fn () => new GetProjectsDto(active: false), 'projekt->select((not aktiv))'],
    'code' => [fn () => new GetProjectsDto(code: 'RND-001'), "projekt->select((code = 'RND-001'))"],
    'type' => [fn () => new GetProjectsDto(typeContains: 'JAG'), "projekt->select((typ.bezeichnung->sqlLike('%JAG%')))"],
    'modified since' => [fn () => new GetProjectsDto(modifiedSince: new DateTimeImmutable('2026-12-10 12:00:00')), 'projekt->select((modifiedDateTime->dateToFloat >= 46366.500000))'],
    'active and type' => [fn () => new GetProjectsDto(active: true, typeContains: 'JAG'), "projekt->select((aktiv) and (typ.bezeichnung->sqlLike('%JAG%')))"],
]);

it('asks for custom fields', function () {
    $request = new GetProjectsRequest(new GetProjectsDto(customFields: ['Proj_Gemeinde', 'code', 'Proj_Gemeinde']));

    expect($request->customFields())->toBe(['Proj_Gemeinde', 'code'])
        ->and((string) $request->body())->toContain(
            '<Resultdef><member>code</member><member>betreffend</member><member>beschrieb</member><member>projektnummer</member><member>dokPfad</member><member>projektleiter</member><member>aktiv</member><member>modifiedDateTime</member>'
        .'<expression><alias>managerAbbreviation</alias><ocl>projektleiter.kuerzel</ocl></expression>'
            .'<expression><alias>customField0</alias><ocl>zusatzfeldAsString(&apos;Proj_Gemeinde&apos;)</ocl></expression>'
            .'<expression><alias>customField1</alias><ocl>zusatzfeldAsString(&apos;code&apos;)</ocl></expression>'
            .'</Resultdef>'
        );
});

it('rejects a custom field name that would change the query', function () {
    (string) (new GetProjectsRequest(new GetProjectsDto(customFields: ["x') or ('"])))->body();
})->throws(InvalidArgumentException::class);

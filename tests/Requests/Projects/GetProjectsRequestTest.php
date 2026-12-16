<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    // Act & Assert
    expect((new GetProjectsRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    // Act & Assert
    expect((new GetProjectsRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    // Act & Assert
    expect((string) (new GetProjectsRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>project</ocl></Selection>'
        .'<Resultdef><member>code</member><member>regarding</member><member>description</member><member>projectnumber</member><member>docPath</member><member>projectmanager</member><member>type</member><member>active</member><member>modifiedDateTime</member>'
        .'<expression><alias>managerAbbreviation</alias><ocl>projectmanager.abbreviation</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>type.designation</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    // Arrange
    Saloon::fake([
        GetProjectsRequest::class => new VertecFixture('Projects/get-projects'),
    ]);

    $connector = new VertecConnector;

    // Act
    $response = $connector->send(new GetProjectsRequest);

    // Assert
    Saloon::assertSent(GetProjectsRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

it('filters the projects', function (GetProjectsDto $filter, string $ocl) {
    // Act & Assert
    expect((string) (new GetProjectsRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetProjectsDto, 'project'],
    'active' => [fn () => new GetProjectsDto(active: true), 'project->select((active))'],
    'inactive' => [fn () => new GetProjectsDto(active: false), 'project->select((not active))'],
    'code' => [fn () => new GetProjectsDto(code: 'RND-001'), "project->select((code = 'RND-001'))"],
    'type' => [fn () => new GetProjectsDto(typeContains: 'Prod'), "project->select((type.designation->sqlLike('%Prod%')))"],
    'modified since' => [fn () => new GetProjectsDto(modifiedSince: new DateTimeImmutable('2026-12-10 12:00:00')), 'project->select((modifiedDateTime->dateToFloat >= 46366.500000))'],
    'active and type' => [fn () => new GetProjectsDto(active: true, typeContains: 'Prod'), "project->select((active) and (type.designation->sqlLike('%Prod%')))"],
    'custom fields' => [fn () => new GetProjectsDto(whereCustomFields: ['Proj_Category' => 'Text', 'Proj_Done' => false]), "project->select(((customFieldAsString('Proj_Category') = 'Text') and (customFieldAsString('Proj_Done') = 'N')))"],
    'limit' => [fn () => new GetProjectsDto(limit: 100), 'project->orderby(objid)->subSequence(1, 100)'],
    'active, limit and offset' => [fn () => new GetProjectsDto(active: true, limit: 100, offset: 200), 'project->select((active))->orderby(objid)->subSequence(201, 300)'],
]);

it('asks for custom fields', function () {
    // Arrange
    $request = new GetProjectsRequest(new GetProjectsDto(customFields: ['Proj_Category', 'code', 'Proj_Category']));

    // Act & Assert
    expect($request->customFields())->toBe(['Proj_Category', 'code'])
        ->and((string) $request->body())->toContain(
            '<Resultdef><member>code</member><member>regarding</member><member>description</member><member>projectnumber</member><member>docPath</member><member>projectmanager</member><member>type</member><member>active</member><member>modifiedDateTime</member>'
        .'<expression><alias>managerAbbreviation</alias><ocl>projectmanager.abbreviation</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>type.designation</ocl></expression>'
            .'<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;Proj_Category&apos;)</ocl></expression>'
            .'<expression><alias>customField1</alias><ocl>customFieldAsString(&apos;code&apos;)</ocl></expression>'
            .'</Resultdef>'
        );
});

it('rejects a custom field name that would change the query', function () {
    // Act & Assert
    (string) (new GetProjectsRequest(new GetProjectsDto(customFields: ["x') or ('"])))->body();
})->throws(InvalidArgumentException::class);

it('asks in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    // Act & Assert
    expect((string) (new GetProjectsRequest(new GetProjectsDto(active: true, code: 'RND-001', typeContains: 'Prod')))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projekt-&gt;select((aktiv) and (code = &apos;RND-001&apos;) and (typ.bezeichnung-&gt;sqlLike(&apos;%Prod%&apos;)))</ocl></Selection>'
        .'<Resultdef><member>code</member><member>betreffend</member><member>beschrieb</member><member>projektnummer</member><member>dokPfad</member><member>projektleiter</member><member>typ</member><member>aktiv</member><member>modifiedDateTime</member>'
        .'<expression><alias>managerAbbreviation</alias><ocl>projektleiter.kuerzel</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>typ.bezeichnung</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

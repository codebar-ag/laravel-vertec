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
        .'<Resultdef><member>code</member><member>betreffend</member><member>aktiv</member></Resultdef>'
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
]);

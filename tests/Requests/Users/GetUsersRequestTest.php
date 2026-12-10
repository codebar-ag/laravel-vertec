<?php

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    expect((new GetUsersRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    expect((new GetUsersRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    expect((string) (new GetUsersRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projektbearbeiter</ocl></Selection>'
        .'<Resultdef><member>name</member><member>kuerzel</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    Saloon::fake([
        GetUsersRequest::class => new VertecFixture('Users/get-users'),
    ]);

    $connector = new VertecConnector;
    $response = $connector->send(new GetUsersRequest);

    Saloon::assertSent(GetUsersRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

it('filters the users', function (GetUsersDto $filter, string $ocl) {
    expect((string) (new GetUsersRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetUsersDto, 'projektbearbeiter'],
    'active' => [fn () => new GetUsersDto(active: true), 'projektbearbeiter->select((aktiv))'],
    'inactive' => [fn () => new GetUsersDto(active: false), 'projektbearbeiter->select((not aktiv))'],
]);

it('asks for custom fields', function () {
    $request = new GetUsersRequest(
        new GetUsersDto(customFields: ['Niederlassung'])
    );

    expect((string) $request->body())->toContain(
        '<expression><alias>customField0</alias><ocl>zusatzfeldAsString(&apos;Niederlassung&apos;)</ocl></expression></Resultdef>'
    );
});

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
        .'<Selection><ocl>user</ocl></Selection>'
        .'<Resultdef><member>name</member><member>abbreviation</member></Resultdef>'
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
    'no filter' => [fn () => new GetUsersDto, 'user'],
    'active' => [fn () => new GetUsersDto(active: true), 'user->select((active))'],
    'inactive' => [fn () => new GetUsersDto(active: false), 'user->select((not active))'],
    'custom field' => [fn () => new GetUsersDto(active: true, whereCustomFields: ['User_Category' => 'Text']), "user->select((active) and ((customFieldAsString('User_Category') = 'Text')))"],
    'limit and offset' => [fn () => new GetUsersDto(limit: 50, offset: 50), 'user->orderby(objid)->subSequence(51, 100)'],
]);

it('asks for custom fields', function () {
    $request = new GetUsersRequest(
        new GetUsersDto(customFields: ['User_Category'])
    );

    expect((string) $request->body())->toContain(
        '<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;User_Category&apos;)</ocl></expression></Resultdef>'
    );
});

it('asks in German when the language is German', function () {
    config()->set('vertec.language', 'de');

    expect((string) (new GetUsersRequest(new GetUsersDto(active: true)))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projektbearbeiter-&gt;select((aktiv))</ocl></Selection>'
        .'<Resultdef><member>name</member><member>kuerzel</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

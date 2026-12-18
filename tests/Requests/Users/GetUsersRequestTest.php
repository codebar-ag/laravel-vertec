<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    // Act & Assert
    expect((new GetUsersRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    // Act & Assert
    expect((new GetUsersRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    // Act & Assert
    expect((string) (new GetUsersRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>user</ocl></Selection>'
        .'<Resultdef><member>name</member><member>abbreviation</member><member>correspondenceEmail</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    // Arrange
    Saloon::fake([
        GetUsersRequest::class => new VertecFixture('Users/get-users'),
    ]);

    $connector = new VertecConnector;

    // Act
    $response = $connector->send(new GetUsersRequest);

    // Assert
    Saloon::assertSent(GetUsersRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

it('filters the users', function (GetUsersDto $filter, string $ocl) {
    // Act & Assert
    expect((string) (new GetUsersRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetUsersDto, 'user'],
    'active' => [fn () => new GetUsersDto(active: true), 'user->select((active))'],
    'inactive' => [fn () => new GetUsersDto(active: false), 'user->select((not active))'],
    'custom field' => [fn () => new GetUsersDto(active: true, whereCustomFields: ['User_Category' => 'Text']), "user->select((active) and ((customFieldAsString('User_Category') = 'Text')))"],
    'group' => [fn () => new GetUsersDto(groupId: '1004'), 'usergroup->select(objid = 1004).users->select((oclIsKindOf(User)))'],
    'group and active' => [fn () => new GetUsersDto(active: true, groupId: '1004'), 'usergroup->select(objid = 1004).users->select((oclIsKindOf(User)))->select((active))'],
    'group, custom field and limit' => [fn () => new GetUsersDto(groupId: '1004', whereCustomFields: ['User_Category' => 'Text'], limit: 50), "usergroup->select(objid = 1004).users->select((oclIsKindOf(User)))->select(((customFieldAsString('User_Category') = 'Text')))->orderby(objid)->subSequence(1, 50)"],
    'limit and offset' => [fn () => new GetUsersDto(limit: 50, offset: 50), 'user->orderby(objid)->subSequence(51, 100)'],
]);

it('asks for custom fields', function () {
    // Arrange
    $request = new GetUsersRequest(
        new GetUsersDto(customFields: ['User_Category'])
    );

    // Act & Assert
    expect((string) $request->body())->toContain(
        '<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;User_Category&apos;)</ocl></expression></Resultdef>'
    );
});

it('asks in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    // Act & Assert
    expect((string) (new GetUsersRequest(new GetUsersDto(active: true)))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>projektbearbeiter-&gt;select((aktiv))</ocl></Selection>'
        .'<Resultdef><member>name</member><member>kuerzel</member><member>briefEmail</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('asks for the users of a group in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    // Act & Assert
    expect((string) (new GetUsersRequest(new GetUsersDto(active: true, groupId: '1004')))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>benutzergruppe-&gt;select(objid = 1004).benutzer-&gt;select((oclIsKindOf(Projektbearbeiter)))-&gt;select((aktiv))</ocl></Selection>'
        .'<Resultdef><member>name</member><member>kuerzel</member><member>briefEmail</member></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('rejects the id of a group that would change the query', function () {
    // Act & Assert
    (new GetUsersRequest(new GetUsersDto(groupId: '1004 or true')))->body();
})->throws(InvalidFilterException::class);

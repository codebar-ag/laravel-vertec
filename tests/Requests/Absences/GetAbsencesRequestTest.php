<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Enums\Method;
use Saloon\Laravel\Saloon;

it('resolves the correct endpoint', function () {
    // Act & Assert
    expect((new GetAbsencesRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    // Act & Assert
    expect((new GetAbsencesRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    // Act & Assert
    expect((string) (new GetAbsencesRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>absence</ocl></Selection>'
        .'<Resultdef>'
        .'<member>user</member><member>typelink</member><member>entryDate</member><member>endDate</member><member>minutesAbsent</member><member>active</member><member>modifiedDateTime</member>'
        .'<expression><alias>typeCode</alias><ocl>typelink.code</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>typelink.asString</ocl></expression>'
        .'<expression><alias>userAbbreviation</alias><ocl>if user.oclIsKindOf(User) then user.oclAsType(User).abbreviation else &apos;&apos; endif</ocl></expression>'
        .'<expression><alias>userIsUser</alias><ocl>if user.oclIsKindOf(User) then &apos;Y&apos; else &apos;N&apos; endif</ocl></expression>'
        .'</Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('can perform the request', function () {
    // Arrange
    Saloon::fake([
        GetAbsencesRequest::class => new VertecFixture('Absences/get-absences'),
    ]);

    $connector = new VertecConnector;

    // Act
    $response = $connector->send(new GetAbsencesRequest);

    // Assert
    Saloon::assertSent(GetAbsencesRequest::class);

    expect($response->status())->toBe(200)
        ->and($response->body())->toContain('<QueryResponse>');
});

it('filters the absences', function (GetAbsencesDto $filter, string $ocl) {
    // Act & Assert
    expect((string) (new GetAbsencesRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetAbsencesDto, 'absence'],
    'user' => [fn () => new GetAbsencesDto(userId: '1001'), 'absence->select((user.objid = 1001))'],
    'from' => [fn () => new GetAbsencesDto(from: new DateTimeImmutable('2026-12-01')), "absence->select(((endDate >= encodeDate(2026,12,1)) or ((endDate.asString = '') and (entryDate >= encodeDate(2026,12,1)))))"],
    'to' => [fn () => new GetAbsencesDto(to: new DateTimeImmutable('2026-12-31')), 'absence->select((entryDate <= encodeDate(2026,12,31)))'],
    'starts from' => [fn () => new GetAbsencesDto(startsFrom: new DateTimeImmutable('2026-12-01')), 'absence->select((entryDate >= encodeDate(2026,12,1)))'],
    'starts from and active' => [fn () => new GetAbsencesDto(startsFrom: new DateTimeImmutable('2026-12-01'), active: true), 'absence->select((entryDate >= encodeDate(2026,12,1)) and (active))'],
    'type' => [fn () => new GetAbsencesDto(typeCode: 'VAC'), "absence->select((typelink.code = 'VAC'))"],
    'inactive' => [fn () => new GetAbsencesDto(active: false), 'absence->select((not active))'],
    'user and active' => [fn () => new GetAbsencesDto(userId: '1001', active: true), 'absence->select((user.objid = 1001) and (active))'],
    'of a user' => [fn () => new GetAbsencesDto(hasUser: true), 'absence->select((user.oclIsKindOf(User)))'],
    'not of a user' => [fn () => new GetAbsencesDto(hasUser: false), 'absence->select((not user.oclIsKindOf(User)))'],
    'user group' => [fn () => new GetAbsencesDto(userGroupId: '1004'), 'absence->select(((user.objid = 1004) or (UserGroup.allInstances->select(objid = 1004).users->includes(user))))'],
    'user group and active' => [fn () => new GetAbsencesDto(active: true, userGroupId: '1004'), 'absence->select((active) and ((user.objid = 1004) or (UserGroup.allInstances->select(objid = 1004).users->includes(user))))'],
    'one of several types' => [fn () => new GetAbsencesDto(active: true, typeIds: ['1002', '1003', '1002']), 'absence->select((active) and ((typelink.objid = 1002) or (typelink.objid = 1003)))'],
    'one of several type codes' => [fn () => new GetAbsencesDto(active: true, typeCodes: ['VAC', 'COMP', 'VAC']), "absence->select((active) and ((typelink.code = 'VAC') or (typelink.code = 'COMP')))"],
    'custom field without a value' => [fn () => new GetAbsencesDto(whereCustomFields: ['Abs_Note' => null]), "absence->select(((customFieldAsString('Abs_Note') = '')))"],
    'active and limit' => [fn () => new GetAbsencesDto(active: true, limit: 100), 'absence->select((active))->orderby(objid)->subSequence(1, 100)'],
]);

it('rejects a filter value that would change the query', function () {
    // Act & Assert
    (new GetAbsencesRequest(new GetAbsencesDto(userId: '1001 or true')))->body();
})->throws(InvalidArgumentException::class);

it('asks for custom fields after its own expressions', function () {
    // Arrange
    $request = new GetAbsencesRequest(
        new GetAbsencesDto(customFields: ['Abw_Bemerkung'])
    );

    // Act & Assert
    expect((string) $request->body())->toContain(
        '<expression><alias>typeName</alias><ocl>typelink.asString</ocl></expression>'
        .'<expression><alias>userAbbreviation</alias><ocl>if user.oclIsKindOf(User) then user.oclAsType(User).abbreviation else &apos;&apos; endif</ocl></expression>'
        .'<expression><alias>userIsUser</alias><ocl>if user.oclIsKindOf(User) then &apos;Y&apos; else &apos;N&apos; endif</ocl></expression>'
        .'<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;Abw_Bemerkung&apos;)</ocl></expression>'
        .'</Resultdef>'
    );
});

it('asks in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    $filter = new GetAbsencesDto(userId: '1001', from: new DateTimeImmutable('2026-12-01'), startsFrom: new DateTimeImmutable('2026-11-01'), typeCode: 'VAC', hasUser: true, typeIds: ['1002'], typeCodes: ['VAC', 'COMP']);

    // Act & Assert
    expect((string) (new GetAbsencesRequest($filter))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>'.htmlspecialchars(
            'abwesenheit->select((bearbeiter.objid = 1001)'
            ." and ((bisDatum >= encodeDate(2026,12,1)) or ((bisDatum.asString = '') and (datum >= encodeDate(2026,12,1))))"
            .' and (datum >= encodeDate(2026,11,1))'
            ." and (typlink.code = 'VAC')"
            .' and (bearbeiter.oclIsKindOf(Projektbearbeiter))'
            .' and ((typlink.objid = 1002))'
            ." and ((typlink.code = 'VAC') or (typlink.code = 'COMP')))",
            ENT_XML1 | ENT_QUOTES
        ).'</ocl></Selection>'
        .'<Resultdef>'
        .'<member>bearbeiter</member><member>typlink</member><member>datum</member><member>bisDatum</member><member>minutenAbwesend</member><member>aktiv</member><member>modifiedDateTime</member>'
        .'<expression><alias>typeCode</alias><ocl>typlink.code</ocl></expression>'
        .'<expression><alias>typeName</alias><ocl>typlink.asString</ocl></expression>'
        .'<expression><alias>userAbbreviation</alias><ocl>if bearbeiter.oclIsKindOf(Projektbearbeiter) then bearbeiter.oclAsType(Projektbearbeiter).kuerzel else &apos;&apos; endif</ocl></expression>'
        .'<expression><alias>userIsUser</alias><ocl>if bearbeiter.oclIsKindOf(Projektbearbeiter) then &apos;Y&apos; else &apos;N&apos; endif</ocl></expression>'
        .'</Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('rejects a type code that would change the query', function (string $code) {
    // Act & Assert
    (new GetAbsencesRequest(new GetAbsencesDto(typeCodes: [$code])))->body();
})->with([
    'single quote' => ["VAC' or true or '"],
    'empty' => [''],
])->throws(InvalidArgumentException::class);

it('asks for the absences of a user group in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    // Act & Assert
    expect((string) (new GetAbsencesRequest(new GetAbsencesDto(userGroupId: '1004')))->body())->toContain(
        '<Selection><ocl>'.htmlspecialchars(
            'abwesenheit->select(((bearbeiter.objid = 1004) or (BenutzerGruppe.allInstances->select(objid = 1004).benutzer->includes(bearbeiter))))',
            ENT_XML1 | ENT_QUOTES
        ).'</ocl></Selection>'
    );
});

it('rejects the id of a user group that would change the query', function () {
    // Act & Assert
    (new GetAbsencesRequest(new GetAbsencesDto(userGroupId: '1004 or true')))->body();
})->throws(InvalidFilterException::class);

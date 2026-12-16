<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Requests\AbsenceTypes\GetAbsenceTypesRequest;
use Saloon\Enums\Method;

it('resolves the correct endpoint', function () {
    // Act & Assert
    expect((new GetAbsenceTypesRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    // Act & Assert
    expect((new GetAbsenceTypesRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    // Act & Assert
    expect((string) (new GetAbsenceTypesRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>absencetype</ocl></Selection>'
        .'<Resultdef><member>code</member><member>description</member><member>kind</member><member>priority</member>'
        .'<member>remarks</member><member>active</member><member>creationDateTime</member><member>modifiedDateTime</member>'
        .'<expression><alias>typeName</alias><ocl>asString</ocl></expression>'
        .'<expression><alias>kindName</alias><ocl>kind.asString</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('filters the absence types', function (GetAbsenceTypesDto $filter, string $ocl) {
    // Act & Assert
    expect((string) (new GetAbsenceTypesRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetAbsenceTypesDto, 'absencetype'],
    'active' => [fn () => new GetAbsenceTypesDto(active: true), 'absencetype->select((active))'],
    'code' => [fn () => new GetAbsenceTypesDto(code: 'VAC'), "absencetype->select((code = 'VAC'))"],
    'codes' => [fn () => new GetAbsenceTypesDto(codes: ['VAC', 'ILL', 'VAC']), "absencetype->select(((code = 'VAC') or (code = 'ILL')))"],
    'ids' => [fn () => new GetAbsenceTypesDto(ids: ['1002', '1003']), 'absencetype->select(((objid = 1002) or (objid = 1003)))'],
    'kind' => [fn () => new GetAbsenceTypesDto(kind: 0), 'absencetype->select((kind = 0))'],
    'modified since' => [fn () => new GetAbsenceTypesDto(modifiedSince: new DateTimeImmutable('2026-12-10 18:00:00')), 'absencetype->select((modifiedDateTime->dateToFloat >= 46366.750000))'],
    'all filters in their order' => [fn () => new GetAbsenceTypesDto(active: true, code: 'VAC', codes: ['ILL'], ids: ['1002'], kind: 1, modifiedSince: new DateTimeImmutable('2026-12-10 18:00:00'), whereCustomFields: ['Type_Approved' => true]), "absencetype->select((active) and (code = 'VAC') and ((code = 'ILL')) and ((objid = 1002)) and (kind = 1) and (modifiedDateTime->dateToFloat >= 46366.750000) and ((customFieldAsString('Type_Approved') = 'Y')))"],
    'yes/no custom field' => [fn () => new GetAbsenceTypesDto(active: true, whereCustomFields: ['Type_Approved' => true]), "absencetype->select((active) and ((customFieldAsString('Type_Approved') = 'Y')))"],
    'limit and offset' => [fn () => new GetAbsenceTypesDto(limit: 10, offset: 10), 'absencetype->orderby(objid)->subSequence(11, 20)'],
]);

it('asks for custom fields', function () {
    // Act & Assert
    expect((string) (new GetAbsenceTypesRequest(new GetAbsenceTypesDto(customFields: ['Type_Approved'])))->body())
        ->toContain('<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;Type_Approved&apos;)</ocl></expression></Resultdef>');
});

it('asks in German when the language is German', function () {
    // Arrange
    config()->set('vertec.language', 'de');

    // Act & Assert
    expect((string) (new GetAbsenceTypesRequest(new GetAbsenceTypesDto(active: false, code: 'VAC', kind: 1)))->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>abwesenheitstyp-&gt;select((not aktiv) and (code = &apos;VAC&apos;) and (art = 1))</ocl></Selection>'
        .'<Resultdef><member>code</member><member>beschrieb</member><member>art</member><member>priority</member>'
        .'<member>bemerkung</member><member>aktiv</member><member>creationDateTime</member><member>modifiedDateTime</member>'
        .'<expression><alias>typeName</alias><ocl>asString</ocl></expression>'
        .'<expression><alias>kindName</alias><ocl>art.asString</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

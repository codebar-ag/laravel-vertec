<?php

use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Requests\AbsenceTypes\GetAbsenceTypesRequest;
use Saloon\Enums\Method;

it('resolves the correct endpoint', function () {
    expect((new GetAbsenceTypesRequest)->resolveEndpoint())->toBe('/xml');
});

it('uses the POST method', function () {
    expect((new GetAbsenceTypesRequest)->getMethod())->toBe(Method::POST);
});

it('queries all objects with their members', function () {
    expect((string) (new GetAbsenceTypesRequest)->body())->toBe(
        '<Envelope><Body><Query>'
        .'<Selection><ocl>absencetype</ocl></Selection>'
        .'<Resultdef><member>code</member><member>description</member><member>active</member>'
        .'<expression><alias>typeName</alias><ocl>asString</ocl></expression></Resultdef>'
        .'</Query></Body></Envelope>'
    );
});

it('filters the absence types', function (GetAbsenceTypesDto $filter, string $ocl) {
    expect((string) (new GetAbsenceTypesRequest($filter))->body())
        ->toContain('<Selection><ocl>'.htmlspecialchars($ocl, ENT_XML1 | ENT_QUOTES).'</ocl></Selection>');
})->with([
    'no filter' => [fn () => new GetAbsenceTypesDto, 'absencetype'],
    'active' => [fn () => new GetAbsenceTypesDto(active: true), 'absencetype->select((active))'],
    'code' => [fn () => new GetAbsenceTypesDto(code: 'VAC'), "absencetype->select((code = 'VAC'))"],
    'yes/no custom field' => [fn () => new GetAbsenceTypesDto(active: true, whereCustomFields: ['Type_Approved' => true]), "absencetype->select((active) and ((customFieldAsString('Type_Approved') = 'Y')))"],
    'limit and offset' => [fn () => new GetAbsenceTypesDto(limit: 10, offset: 10), 'absencetype->orderby(objid)->subSequence(11, 20)'],
]);

it('asks for custom fields', function () {
    expect((string) (new GetAbsenceTypesRequest(new GetAbsenceTypesDto(customFields: ['Type_Approved'])))->body())
        ->toContain('<expression><alias>customField0</alias><ocl>customFieldAsString(&apos;Type_Approved&apos;)</ocl></expression></Resultdef>');
});

<?php

use CodebarAg\Vertec\Dto\AbsenceTypes\AbsenceTypeDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Requests\AbsenceTypes\GetAbsenceTypesRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Saloon;

it('returns an array of AbsenceTypeDto on success', function () {
    Saloon::fake([GetAbsenceTypesRequest::class => new VertecFixture('AbsenceTypes/get-absence-types')]);

    $response = Vertec::getAbsenceTypes();

    expect($response->error())->toBeNull()
        ->and($response->dto())->toBeArray()->not->toBeEmpty()
        ->and($response->dto()[0])->toBeInstanceOf(AbsenceTypeDto::class)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->code)->toBe('TYPE1')
        ->and($response->dto()[0]->name)->toBe('Type 1')
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->dto()[0]->customFields)->toBe([]);
});

it('reads the custom fields and the German names of an absence type', function () {
    Saloon::fake([GetAbsenceTypesRequest::class => MockResponse::make(
        '<Envelope><Body><QueryResponse>'
        .'<AbwesenheitsTyp><objid>1</objid><aktiv>1</aktiv><beschrieb>Description 1</beschrieb><code>A</code><typeName>Type 1</typeName><customField0>Y</customField0></AbwesenheitsTyp>'
        .'<AbwesenheitsTyp><objid>2</objid><aktiv>0</aktiv><beschrieb/><code>B</code><typeName>Type 2</typeName><customField0>N</customField0></AbwesenheitsTyp>'
        .'</QueryResponse></Body></Envelope>'
    )]);

    $types = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(customFields: ['Type_Approved']))->dto();

    expect($types[0]->description)->toBe('Description 1')
        ->and($types[0]->active)->toBeTrue()
        ->and($types[0]->customFields)->toBe(['Type_Approved' => 'Y'])
        ->and($types[1]->description)->toBeNull()
        ->and($types[1]->active)->toBeFalse()
        ->and($types[1]->customFields)->toBe(['Type_Approved' => 'N']);
});

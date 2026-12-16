<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\AbsenceTypes\AbsenceTypeDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Requests\AbsenceTypes\GetAbsenceTypesRequest;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Saloon;

it('returns an array of AbsenceTypeDto on success', function () {
    // Arrange
    Saloon::fake([GetAbsenceTypesRequest::class => new VertecFixture('AbsenceTypes/get-absence-types')]);

    // Act
    $response = Vertec::getAbsenceTypes();

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toBeArray()->not->toBeEmpty()
        ->and($response->dto()[0])->toBeInstanceOf(AbsenceTypeDto::class)
        ->and($response->dto()[0]->id)->toBe('101')
        ->and($response->dto()[0]->code)->toBe('TYPE1')
        ->and($response->dto()[0]->name)->toBe('Type 1')
        ->and($response->dto()[0]->active)->toBeTrue()
        ->and($response->dto()[0]->kind)->toBe(0)
        ->and($response->dto()[0]->kindName)->toBe('Kind 1')
        ->and($response->dto()[0]->priority)->toBe(1)
        ->and($response->dto()[0]->remarks)->toBe('Remarks 1')
        ->and($response->dto()[0]->createdAt?->toDateTimeString())->toBe('2026-01-01 08:00:01')
        ->and($response->dto()[0]->modifiedAt?->toDateTimeString())->toBe('2026-01-01 12:00:01')
        ->and($response->dto()[2]->kind)->toBe(2)
        ->and($response->dto()[0]->customFields)->toBe([]);
});

it('reads the custom fields and the German names of an absence type', function () {
    // Arrange
    Saloon::fake([GetAbsenceTypesRequest::class => MockResponse::make(
        '<Envelope><Body><QueryResponse>'
        .'<AbwesenheitsTyp><objid>1</objid><aktiv>1</aktiv><beschrieb>Description 1</beschrieb><code>A</code><art>0</art><priority>1</priority><bemerkung>Remarks 1</bemerkung><typeName>Type 1</typeName><kindName>Kind 1</kindName><customField0>Y</customField0></AbwesenheitsTyp>'
        .'<AbwesenheitsTyp><objid>2</objid><aktiv>0</aktiv><beschrieb/><code>B</code><art>2</art><priority>3</priority><bemerkung/><creationDateTime/><modifiedDateTime/><typeName>Type 2</typeName><customField0>N</customField0></AbwesenheitsTyp>'
        .'</QueryResponse></Body></Envelope>'
    )]);

    // Act
    $types = Vertec::getAbsenceTypes(new GetAbsenceTypesDto(customFields: ['Type_Approved']))->dto();

    // Assert
    expect($types[0]->description)->toBe('Description 1')
        ->and($types[0]->active)->toBeTrue()
        ->and($types[0]->kind)->toBe(0)
        ->and($types[0]->kindName)->toBe('Kind 1')
        ->and($types[0]->priority)->toBe(1)
        ->and($types[0]->remarks)->toBe('Remarks 1')
        ->and($types[0]->customFields)->toBe(['Type_Approved' => 'Y'])
        ->and($types[1]->description)->toBeNull()
        ->and($types[1]->active)->toBeFalse()
        ->and($types[1]->kind)->toBe(2)
        ->and($types[1]->kindName)->toBeNull()
        ->and($types[1]->priority)->toBe(3)
        ->and($types[1]->remarks)->toBeNull()
        ->and($types[1]->createdAt)->toBeNull()
        ->and($types[1]->modifiedAt)->toBeNull()
        ->and($types[1]->customFields)->toBe(['Type_Approved' => 'N']);
});

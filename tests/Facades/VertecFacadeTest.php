<?php

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Request;
use Saloon\Laravel\Saloon;

it('resolves to VertecConnector', function () {
    expect(Vertec::getFacadeRoot())->toBeInstanceOf(VertecConnector::class);
});

it('getUsers proxies to connector and returns UserResponse', function () {
    Saloon::fake([GetUsersRequest::class => new VertecFixture('Users/get-users')]);

    $response = Vertec::getUsers();

    expect($response)->toBeInstanceOf(UserResponse::class)
        ->and($response->dto()[1]->name)->toBe('User 2');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<member>name</member><member>abbreviation</member>'));
});

it('getProjects proxies to connector and returns ProjectResponse', function () {
    Saloon::fake([GetProjectsRequest::class => new VertecFixture('Projects/get-projects')]);

    $response = Vertec::getProjects();

    expect($response)->toBeInstanceOf(ProjectResponse::class)
        ->and($response->dto()[0]->code)->toBe('PROJECT-1');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>project</ocl>'));
});

it('getAbsences proxies to connector and returns AbsenceResponse', function () {
    Saloon::fake([GetAbsencesRequest::class => new VertecFixture('Absences/get-absences')]);

    $response = Vertec::getAbsences();

    expect($response)->toBeInstanceOf(AbsenceResponse::class)
        ->and($response->dto()[0]->userId)->toBe('103');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>absence</ocl>'));
});

it('passes the filter on to the request', function () {
    Saloon::fake([GetProjectsRequest::class => new VertecFixture('Projects/get-projects')]);

    Vertec::getProjects(new GetProjectsDto(active: true));

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>project-&gt;select((active))</ocl>'));
});

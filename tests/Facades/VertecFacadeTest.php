<?php

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\Employees\GetEmployeesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\Employees\EmployeeResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Tests\Support\VertecFixture;
use CodebarAg\Vertec\VertecConnector;
use Saloon\Http\Request;
use Saloon\Laravel\Saloon;

it('resolves to VertecConnector', function () {
    expect(Vertec::getFacadeRoot())->toBeInstanceOf(VertecConnector::class);
});

it('getEmployees proxies to connector and returns EmployeeResponse', function () {
    Saloon::fake([GetEmployeesRequest::class => new VertecFixture('Employees/get-employees')]);

    $response = Vertec::getEmployees();

    expect($response)->toBeInstanceOf(EmployeeResponse::class)
        ->and($response->dto()[1]->name)->toBe('Employee 2');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<member>name</member><member>kuerzel</member>'));
});

it('getProjects proxies to connector and returns ProjectResponse', function () {
    Saloon::fake([GetProjectsRequest::class => new VertecFixture('Projects/get-projects')]);

    $response = Vertec::getProjects();

    expect($response)->toBeInstanceOf(ProjectResponse::class)
        ->and($response->dto()[0]->code)->toBe('PROJECT-1');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>projekt</ocl>'));
});

it('getAbsences proxies to connector and returns AbsenceResponse', function () {
    Saloon::fake([GetAbsencesRequest::class => new VertecFixture('Absences/get-absences')]);

    $response = Vertec::getAbsences();

    expect($response)->toBeInstanceOf(AbsenceResponse::class)
        ->and($response->dto()[0]->employeeId)->toBe('1958');

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>abwesenheit</ocl>'));
});

it('passes the filter on to the request', function () {
    Saloon::fake([GetProjectsRequest::class => new VertecFixture('Projects/get-projects')]);

    Vertec::getProjects(new GetProjectsDto(active: true));

    Saloon::assertSent(fn (Request $request) => str_contains((string) $request->body(), '<ocl>projekt-&gt;select((aktiv))</ocl>'));
});

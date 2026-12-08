<?php

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Employees\EmployeeResponse;

it('can get employees', function () {
    $response = Vertec::getEmployees();

    expect($response)->toBeInstanceOf(EmployeeResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(EmployeeDto::class);
})->group('live');

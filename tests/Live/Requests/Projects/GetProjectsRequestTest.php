<?php

use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;

it('can get projects', function () {
    $response = Vertec::getProjects();

    expect($response)->toBeInstanceOf(ProjectResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(ProjectDto::class);
})->group('live');

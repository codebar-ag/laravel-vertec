<?php

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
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

it('can filter projects', function () {
    $code = Vertec::getProjects()->dto()[0]->code;

    $response = Vertec::getProjects(new GetProjectsDto(active: true, code: $code));

    expect($response->error())->toBeNull()
        ->and($response->dto())->toHaveCount(1)
        ->and($response->dto()[0]->code)->toBe($code);

    $all = Vertec::getProjects()->dto();

    foreach ([true, false] as $active) {
        $response = Vertec::getProjects(new GetProjectsDto(active: $active));

        expect($response->error())->toBeNull()
            ->and($response->dto())->toHaveCount(count(array_filter($all, fn ($project) => $project->active === $active)));
    }
})->group('live');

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

it('reads projects page by page', function () {
    $all = collect(Vertec::getProjects()->dto())->sortBy(fn (ProjectDto $project): int => (int) $project->id)->pluck('id')->values();

    $first = Vertec::getProjects(new GetProjectsDto(limit: 2));
    $second = Vertec::getProjects(new GetProjectsDto(limit: 2, offset: 2));
    $afterTheLast = Vertec::getProjects(new GetProjectsDto(limit: 2, offset: $all->count()));

    expect($first->error())->toBeNull()
        ->and(collect($first->dto())->pluck('id')->all())->toBe($all->slice(0, 2)->values()->all())
        ->and(collect($second->dto())->pluck('id')->all())->toBe($all->slice(2, 2)->values()->all())
        ->and($afterTheLast->error())->toBeNull()
        ->and($afterTheLast->dto())->toBe([]);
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

it('reads the members of a project', function () {
    $response = Vertec::getProjects();

    expect($response->error())->toBeNull();

    $projects = collect($response->dto());

    expect($projects->pluck('modifiedAt')->filter())->not->toBeEmpty()
        ->and($projects->whereNotNull('managerId')->every(fn (ProjectDto $project): bool => ctype_digit($project->managerId)))->toBeTrue();
})->group('live');

it('can filter projects by the last change and by the project type', function () {
    $all = collect(Vertec::getProjects()->dto());
    $newest = $all->max('modifiedAt');

    $response = Vertec::getProjects(new GetProjectsDto(modifiedSince: $newest));

    expect($response->error())->toBeNull()
        ->and(count($response->dto()))->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual($all->count())
        ->and(collect($response->dto())->min('modifiedAt')->greaterThanOrEqualTo($newest->startOfSecond()))->toBeTrue();

    $response = Vertec::getProjects(new GetProjectsDto(modifiedSince: $newest->addDay()));

    expect($response->error())->toBeNull()
        ->and($response->dto())->toBe([]);

    $typeName = $all->whereNotNull('typeName')->first()?->typeName;

    $part = mb_substr($typeName, 1);

    $response = Vertec::getProjects(new GetProjectsDto(typeContains: $part));

    expect($response->error())->toBeNull()
        ->and($response->dto())->not->toBeEmpty()
        ->toHaveCount($all->filter(fn (ProjectDto $project): bool => str_contains((string) $project->typeName, $part))->count());

    $response = Vertec::getProjects(new GetProjectsDto(typeContains: 'no project type is named like this'));

    expect($response->error())->toBeNull()
        ->and($response->dto())->toBe([]);
})->group('live');

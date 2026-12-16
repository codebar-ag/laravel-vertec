<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;

it('can get projects', function () {
    // Act
    $response = Vertec::getProjects();

    // Assert
    expect($response)->toBeInstanceOf(ProjectResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(ProjectDto::class);
})->group('live');

it('reads projects page by page', function () {
    // Arrange
    $all = collect(Vertec::getProjects()->dto())->sortBy(fn (ProjectDto $project): int => (int) $project->id)->pluck('id')->values();

    // Act
    $first = Vertec::getProjects(new GetProjectsDto(limit: 2));
    $second = Vertec::getProjects(new GetProjectsDto(limit: 2, offset: 2));
    $afterTheLast = Vertec::getProjects(new GetProjectsDto(limit: 2, offset: $all->count()));

    // Assert
    expect($first->error())->toBeNull()
        ->and(collect($first->dto())->pluck('id')->all())->toBe($all->slice(0, 2)->values()->all())
        ->and(collect($second->dto())->pluck('id')->all())->toBe($all->slice(2, 2)->values()->all())
        ->and($afterTheLast->error())->toBeNull()
        ->and($afterTheLast->dto())->toBe([]);
})->group('live');

it('can filter projects', function () {
    // Arrange
    $code = Vertec::getProjects()->dto()[0]->code;

    // Act
    $response = Vertec::getProjects(new GetProjectsDto(active: true, code: $code));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toHaveCount(1)
        ->and($response->dto()[0]->code)->toBe($code);

    // Arrange
    $all = Vertec::getProjects()->dto();

    foreach ([true, false] as $active) {
        // Act
        $response = Vertec::getProjects(new GetProjectsDto(active: $active));

        // Assert
        expect($response->error())->toBeNull()
            ->and($response->dto())->toHaveCount(count(array_filter($all, fn ($project) => $project->active === $active)));
    }
})->group('live');

it('reads the members of a project', function () {
    // Act
    $response = Vertec::getProjects();

    // Assert
    expect($response->error())->toBeNull();

    // Assert
    $projects = collect($response->dto());

    expect($projects->pluck('modifiedAt')->filter())->not->toBeEmpty()
        ->and($projects->whereNotNull('managerId')->every(fn (ProjectDto $project): bool => ctype_digit($project->managerId)))->toBeTrue();
})->group('live');

it('can filter projects by the last change and by the project type', function () {
    // Arrange
    $all = collect(Vertec::getProjects()->dto());
    $newest = $all->max('modifiedAt');

    // Act
    $response = Vertec::getProjects(new GetProjectsDto(modifiedSince: $newest));

    // Assert
    expect($response->error())->toBeNull()
        ->and(count($response->dto()))->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual($all->count())
        ->and(collect($response->dto())->min('modifiedAt')->greaterThanOrEqualTo($newest->startOfSecond()))->toBeTrue();

    // Act
    $response = Vertec::getProjects(new GetProjectsDto(modifiedSince: $newest->addDay()));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toBe([]);

    // Arrange
    $typeName = $all->whereNotNull('typeName')->first()?->typeName;

    $part = mb_substr($typeName, 1);

    // Act
    $response = Vertec::getProjects(new GetProjectsDto(typeContains: $part));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->not->toBeEmpty()
        ->toHaveCount($all->filter(fn (ProjectDto $project): bool => str_contains((string) $project->typeName, $part))->count());

    // Act
    $response = Vertec::getProjects(new GetProjectsDto(typeContains: 'no project type is named like this'));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->toBe([]);
})->group('live');

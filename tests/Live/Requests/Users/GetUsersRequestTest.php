<?php

declare(strict_types=1);

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use CodebarAg\Vertec\Tests\Support\UserGroups;

it('can get users', function () {
    // Act
    $response = Vertec::getUsers();

    // Assert
    expect($response)->toBeInstanceOf(UserResponse::class)
        ->and($response->successful())->toBeTrue()
        ->and($response->dto())->toBeArray()
        ->each->toBeInstanceOf(UserDto::class);
})->group('live');

it('reads the email of the users', function () {
    // Act
    $response = Vertec::getUsers();

    // Assert
    expect($response->error())->toBeNull();

    foreach ($response->dto() as $user) {
        expect($user->values)->toHaveKey('correspondenceEmail')
            ->and($user->email === null || str_contains($user->email, '@'))->toBeTrue();
    }
})->group('live');

it('can filter users', function () {
    // Act
    $response = Vertec::getUsers(new GetUsersDto(active: true));

    // Assert
    expect($response->error())->toBeNull()
        ->and($response->dto())->not->toBeEmpty();
})->group('live');

it('filters users by the group they are a member of', function () {
    // Arrange
    $users = collect(Vertec::getUsers()->dto());
    $groupIds = UserGroups::ids();
    $membersOfAllGroups = 0;

    // Assert
    expect($groupIds)->not->toBeEmpty();

    foreach ($groupIds as $groupId) {
        // Act
        $members = Vertec::getUsers(new GetUsersDto(groupId: $groupId));
        $activeMembers = Vertec::getUsers(new GetUsersDto(active: true, groupId: $groupId));
        $firstMember = Vertec::getUsers(new GetUsersDto(groupId: $groupId, limit: 1));

        // Assert
        expect($members->error())->toBeNull()
            ->and($activeMembers->error())->toBeNull()
            ->and($firstMember->error())->toBeNull();

        $memberIds = collect($members->dto())->pluck('id');
        $activeIds = collect(Vertec::getUsers(new GetUsersDto(active: true))->dto())->pluck('id');

        expect($memberIds->diff($users->pluck('id'))->all())->toBe([])
            ->and(collect($activeMembers->dto())->pluck('id')->sort()->values()->all())->toBe($memberIds->intersect($activeIds)->sort()->values()->all())
            ->and(collect($firstMember->dto())->pluck('id')->all())->toBe($memberIds->sort()->take(1)->values()->all());

        $membersOfAllGroups += $memberIds->count();
    }

    expect($membersOfAllGroups)->toBeGreaterThan(0);
})->group('live');

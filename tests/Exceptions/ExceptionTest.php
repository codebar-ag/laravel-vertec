<?php

declare(strict_types=1);

use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use CodebarAg\Vertec\Exceptions\InvalidLanguageException;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Users\GetUsersTranslation;

it('names what is wrong with a filter', function (InvalidFilterException $exception, string $message) {
    // Assert
    expect($exception)->toBeInstanceOf(InvalidArgumentException::class)
        ->and($exception->getMessage())->toBe($message);
})->with([
    'negative offset' => [fn () => InvalidFilterException::negativeOffset(-1), 'An offset must not be below zero, -1 given.'],
    'offset without limit' => [fn () => InvalidFilterException::offsetWithoutLimit(), 'An offset needs a limit.'],
    'limit below one' => [fn () => InvalidFilterException::limitBelowOne(0), 'A limit must be at least 1, 0 given.'],
    'empty text' => [fn () => InvalidFilterException::emptyText(), 'A filter text must not be empty, pass null to leave the filter out.'],
    'empty custom field text' => [fn () => InvalidFilterException::emptyCustomFieldText(), 'A filter text must not be empty, pass null for a custom field without a value.'],
    'custom field without name' => [fn () => InvalidFilterException::customFieldWithoutName(), 'A custom field is filtered by its name, as the key of its value.'],
    'custom field value' => [fn () => InvalidFilterException::customFieldValue('A', 5), 'The custom field "A" is filtered by a text, true, false or null, int given.'],
    'object id' => [fn () => InvalidFilterException::objectId('1x'), 'A Vertec object id consists of digits only, "1x" given.'],
    'unsafe text' => [fn () => InvalidFilterException::unsafeText(), 'A filter text must not contain a single quote or a control character.'],
    'invalid encoding' => [fn () => InvalidFilterException::invalidEncoding(), 'A text that is sent to Vertec must be valid UTF-8.'],
]);

it('throws an InvalidFilterException for a filter value that cannot be sent', function (Closure $filter) {
    // Act & Assert
    $filter();
})->with([
    'object id' => [fn () => Ocl::whereId('objid', '1 or true')],
    'empty text' => [fn () => Ocl::whereString('code', '')],
    'single quote' => [fn () => Ocl::whereString('code', "A'B")],
    'offset without limit' => [fn () => Ocl::page('project', null, 10)],
    'custom field without name' => [fn () => Ocl::whereCustomFields(['value'])],
    'custom field with a number' => [fn () => Ocl::whereCustomFields(['A' => 5])],
    'custom field with a list' => [fn () => Ocl::whereCustomFields(['A' => ['x']])],
])->throws(InvalidFilterException::class);

it('names the language that is not known', function () {
    // Act
    $exception = InvalidLanguageException::for('fr');

    // Assert
    expect($exception)->toBeInstanceOf(InvalidArgumentException::class)
        ->and($exception->getMessage())->toBe('The Vertec language must be one of "en", "de", "fr" given.');
});

it('throws an InvalidLanguageException for a configured value that is no language', function () {
    // Arrange
    config()->set('vertec.language', 'fr');

    // Act & Assert
    GetUsersTranslation::language();
})->throws(InvalidLanguageException::class);

it('carries the translation and the key word that is not known', function () {
    // Act
    $member = UnknownKeyWordException::forMember(GetUsersTranslation::class, 'abreviation');
    $class = UnknownKeyWordException::forClass(GetUsersTranslation::class, 'project');

    // Assert
    expect($member)->toBeInstanceOf(InvalidArgumentException::class)
        ->and($member->translation)->toBe(GetUsersTranslation::class)
        ->and($member->key)->toBe('abreviation')
        ->and($member->getMessage())->toBe('GetUsersTranslation has no member for the key word "abreviation".')
        ->and($class->getMessage())->toBe('GetUsersTranslation has no class for the key word "project".');
});

it('carries the member of an answer that is missing or invalid', function () {
    // Act
    $missing = InvalidResponseException::missing('objid');
    $invalid = InvalidResponseException::invalid('active', 'maybe');

    // Assert
    expect($missing->member)->toBe('objid')
        ->and($missing->getMessage())->toBe('Vertec returned no value for the required member "objid".')
        ->and($invalid->member)->toBe('active')
        ->and($invalid->getMessage())->toBe('Vertec returned "maybe" for the member "active", which is not a valid value.');
});

<?php

declare(strict_types=1);

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Translations\Absences\GetAbsencesTranslation;
use CodebarAg\Vertec\Translations\AbsenceTypes\GetAbsenceTypesTranslation;
use CodebarAg\Vertec\Translations\Projects\GetProjectsTranslation;
use CodebarAg\Vertec\Translations\Users\GetUsersTranslation;

it('translates a key word to the language that is given', function () {
    // Act & Assert
    expect(GetAbsencesTranslation::key('user', Language::German))->toBe('bearbeiter')
        ->and(GetAbsencesTranslation::key('user', Language::English))->toBe('user')
        ->and(GetAbsencesTranslation::class('user', Language::German))->toBe('Projektbearbeiter')
        ->and(GetAbsencesTranslation::class('user', Language::English))->toBe('User')
        ->and(GetAbsencesTranslation::path('typelink.code', Language::German))->toBe('typlink.code');
});

it('names all objects of a class in lower case', function () {
    // Act & Assert
    expect(GetUsersTranslation::objects('user', Language::English))->toBe('user')
        ->and(GetUsersTranslation::objects('user', Language::German))->toBe('projektbearbeiter')
        ->and(GetProjectsTranslation::objects('project', Language::English))->toBe('project')
        ->and(GetProjectsTranslation::objects('project', Language::German))->toBe('projekt')
        ->and(GetAbsencesTranslation::objects('absence', Language::English))->toBe('absence')
        ->and(GetAbsencesTranslation::objects('absence', Language::German))->toBe('abwesenheit')
        ->and(GetAbsenceTypesTranslation::objects('absencetype', Language::English))->toBe('absencetype')
        ->and(GetAbsenceTypesTranslation::objects('absencetype', Language::German))->toBe('abwesenheitstyp');
});

it('reads the configured language', function (string|Language $configured, Language $language) {
    // Arrange
    config()->set('vertec.language', $configured);

    // Act & Assert
    expect(GetUsersTranslation::language())->toBe($language);
})->with([
    'English' => ['en', Language::English],
    'German' => ['de', Language::German],
    'a case of the enum' => [Language::German, Language::German],
]);

it('rejects a configured value that is no language', function (mixed $configured, string $given) {
    // Arrange
    config()->set('vertec.language', $configured);

    // Act & Assert
    expect(fn () => GetUsersTranslation::language())
        ->toThrow(InvalidArgumentException::class, 'The Vertec language must be one of "en", "de", "'.$given.'" given.');
})->with([
    'a language Vertec has no names in' => ['fr', 'fr'],
    'not configured' => [null, 'null'],
    'empty' => ['', ''],
    'no text' => [['de'], 'array'],
]);

it('rejects a member key word it does not know', function () {
    // Act & Assert
    GetUsersTranslation::key('abreviation', Language::English);
})->throws(InvalidArgumentException::class, 'GetUsersTranslation has no member for the key word "abreviation".');

it('rejects a class key word it does not know', function () {
    // Act & Assert
    GetUsersTranslation::class('project', Language::English);
})->throws(InvalidArgumentException::class, 'GetUsersTranslation has no class for the key word "project".');

it('rejects a key word it does not know in a path', function () {
    // Act & Assert
    GetProjectsTranslation::path('type.name', Language::English);
})->throws(InvalidArgumentException::class);

it('knows the names of a member in every language', function () {
    // Act & Assert
    expect(GetAbsencesTranslation::names(['user', 'endDate']))->toBe([
        'user' => 'user',
        'bearbeiter' => 'user',
        'enddate' => 'endDate',
        'bisdatum' => 'endDate',
    ]);
});

it('has a name in every language for every key word a request uses', function (string $translation, array $keys, array $classes) {
    // Act & Assert
    foreach (Language::cases() as $language) {
        foreach ($keys as $key) {
            expect($translation::key($key, $language))->not->toBe('');
        }

        foreach ($classes as $class) {
            expect($translation::class($class, $language))->not->toBe('');
        }
    }
})->with([
    'users' => [GetUsersTranslation::class, ['name', 'abbreviation', 'correspondenceEmail', 'active', 'members'], ['user', 'group']],
    'projects' => [GetProjectsTranslation::class, ['code', 'regarding', 'description', 'projectnumber', 'docPath', 'projectmanager', 'type', 'active', 'modifiedDateTime', 'abbreviation', 'designation'], ['project']],
    'absences' => [GetAbsencesTranslation::class, ['user', 'typelink', 'entryDate', 'endDate', 'minutesAbsent', 'active', 'modifiedDateTime', 'abbreviation', 'code', 'members'], ['absence', 'user', 'group']],
    'absence types' => [GetAbsenceTypesTranslation::class, ['code', 'description', 'active', 'kind', 'priority', 'remarks', 'creationDateTime', 'modifiedDateTime'], ['absencetype']],
]);

it('has a value, a label and a color for every language', function (Language $language, string $value, string $label, string $color) {
    // Act & Assert
    expect($language->value)->toBe($value)
        ->and($language->label())->toBe($label)
        ->and($language->color())->toBe($color);
})->with([
    'English' => [Language::English, 'en', 'English', 'blue'],
    'German' => [Language::German, 'de', 'German', 'gray'],
]);

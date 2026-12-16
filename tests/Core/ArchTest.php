<?php

declare(strict_types=1);

use CodebarAg\Vertec\Contracts\Filter;
use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Responses\VertecResponse;
use CodebarAg\Vertec\Translations\Translation;
use Saloon\CachePlugin\Contracts\Cacheable;
use Saloon\CachePlugin\Traits\HasCaching;
use Saloon\Http\Request;

arch('no debugging functions are used')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('every class uses strict types')
    ->expect('CodebarAg\Vertec')
    ->toUseStrictTypes();

arch('env is only read in the config file')
    ->expect('env')
    ->not->toBeUsedIn('CodebarAg\Vertec')
    ->ignoring('CodebarAg\Vertec\Tests');

arch('DTOs have the suffix Dto')
    ->expect('CodebarAg\Vertec\Dto')
    ->toHaveSuffix('Dto');

arch('requests have the suffix Request and are query requests')
    ->expect('CodebarAg\Vertec\Requests')
    ->toHaveSuffix('Request')
    ->toExtend(QueryRequest::class)
    ->ignoring(QueryRequest::class);

arch('every request is a Saloon request that is cached')
    ->expect('CodebarAg\Vertec\Requests')
    ->toExtend(Request::class)
    ->toImplement(Cacheable::class);

arch('the query request caches with the cache plugin of Saloon')
    ->expect(QueryRequest::class)
    ->toUseTrait(HasCaching::class);

arch('responses have the suffix Response and are Vertec responses')
    ->expect('CodebarAg\Vertec\Responses')
    ->toHaveSuffix('Response')
    ->toBeReadonly()
    ->toExtend(VertecResponse::class)
    ->ignoring(VertecResponse::class);

arch('exceptions have the suffix Exception and are final')
    ->expect('CodebarAg\Vertec\Exceptions')
    ->toHaveSuffix('Exception')
    ->toBeFinal()
    ->toExtend(Exception::class);

arch('translations have the suffix Translation and are translations')
    ->expect('CodebarAg\Vertec\Translations')
    ->toHaveSuffix('Translation')
    ->toExtend(Translation::class)
    ->ignoring(Translation::class);

arch('enums are string backed and have a label and a color')
    ->expect('CodebarAg\Vertec\Enums')
    ->toBeStringBackedEnums()
    ->toHaveMethod('label')
    ->toHaveMethod('color');

arch('support classes are final')
    ->expect('CodebarAg\Vertec\Support')
    ->toBeFinal();

it('marks every support and translation class as internal', function (string $file) {
    // Arrange
    $class = 'CodebarAg\\Vertec\\'.str_replace('/', '\\', substr($file, strlen(dirname(__DIR__, 2).'/src/'), -4));

    // Act
    $docComment = (new ReflectionClass($class))->getDocComment();

    // Assert
    expect($docComment)->toBeString()->toContain('@internal');
})->with(fn () => [
    ...glob(dirname(__DIR__, 2).'/src/Support/*.php'),
    ...glob(dirname(__DIR__, 2).'/src/Translations/*.php'),
    ...glob(dirname(__DIR__, 2).'/src/Translations/*/*.php'),
]);

arch('contracts are interfaces')
    ->expect('CodebarAg\Vertec\Contracts')
    ->toBeInterfaces();

it('lets every filter DTO be read by a query request', function (string $filter) {
    // Act & Assert
    expect(new $filter)->toBeInstanceOf(Filter::class);
})->with([
    GetAbsencesDto::class,
    GetAbsenceTypesDto::class,
    GetProjectsDto::class,
    GetUsersDto::class,
]);

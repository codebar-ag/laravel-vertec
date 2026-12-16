<?php

declare(strict_types=1);

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

it('reads a point in time in the time zone of the Vertec instance', function () {
    // Arrange
    config()->set('vertec.timezone', 'Europe/Zurich');

    // Act
    $dateTime = Value::nullableDateTime(['modifiedDateTime' => '2026-12-10T14:03:22'], 'modifiedDateTime');

    // Assert
    expect($dateTime?->timezoneName)->toBe('Europe/Zurich')
        ->and($dateTime?->toDateTimeString())->toBe('2026-12-10 14:03:22')
        ->and($dateTime?->utc()->toDateTimeString())->toBe('2026-12-10 13:03:22');
});

it('reads a point in time in the time zone of the application when none is configured', function () {
    // Act
    $dateTime = Value::nullableDateTime(['modifiedDateTime' => '2026-12-10T14:03:22'], 'modifiedDateTime');

    // Assert
    expect($dateTime?->timezoneName)->toBe(date_default_timezone_get())
        ->and($dateTime?->toDateTimeString())->toBe('2026-12-10 14:03:22');
});

it('reads a whole number that every object has', function () {
    // Act & Assert
    expect(Value::int(['priority' => '3'], 'priority'))->toBe(3)
        ->and(Value::int(['kind' => '0'], 'kind'))->toBe(0);
});

it('rejects a whole number that is missing or no number', function (array $data) {
    // Act & Assert
    Value::int($data, 'kind');
})->with([
    'missing' => [[]],
    'empty' => [['kind' => '']],
    'no number' => [['kind' => 'one']],
])->throws(InvalidResponseException::class);

it('reads a text and takes an empty one as none', function () {
    // Act & Assert
    expect(Value::string(['code' => 'A'], 'code'))->toBe('A')
        ->and(Value::nullableString(['code' => 'A'], 'code'))->toBe('A')
        ->and(Value::nullableString(['code' => ''], 'code'))->toBeNull()
        ->and(Value::nullableString([], 'code'))->toBeNull()
        ->and(Value::nullableString(['code' => ['objref' => '1']], 'code'))->toBeNull()
        ->and(Value::nullableString(['user' => ['objref' => '1']], 'user.objref'))->toBe('1');
});

it('rejects a text that is missing', function (array $data) {
    // Act & Assert
    Value::string($data, 'objid');
})->with([
    'missing' => [[]],
    'empty' => [['objid' => '']],
])->throws(InvalidResponseException::class, 'objid');

it('reads a flag', function (?string $value, ?bool $expected) {
    // Act & Assert
    expect(Value::nullableBool(['active' => $value], 'active'))->toBe($expected);
})->with([
    ['1', true],
    ['Y', true],
    ['0', false],
    ['N', false],
    ['', null],
    [null, null],
]);

it('reads a flag that every object has', function () {
    // Act & Assert
    expect(Value::bool(['active' => '1'], 'active'))->toBeTrue()
        ->and(Value::bool(['active' => 'N'], 'active'))->toBeFalse();
});

it('rejects a flag that is missing or no flag', function (Closure $read) {
    // Act & Assert
    $read();
})->with([
    'missing' => [fn () => Value::bool([], 'active')],
    'empty' => [fn () => Value::bool(['active' => ''], 'active')],
    'no flag' => [fn () => Value::bool(['active' => 'yes'], 'active')],
    'no flag, nullable' => [fn () => Value::nullableBool(['active' => 'true'], 'active')],
])->throws(InvalidResponseException::class, 'active');

it('reads a whole number Vertec may leave empty', function (array $data, ?int $expected) {
    // Act & Assert
    expect(Value::nullableInt($data, 'minutesAbsent'))->toBe($expected);
})->with([
    'number' => [['minutesAbsent' => '240'], 240],
    'below zero' => [['minutesAbsent' => '-30'], -30],
    'empty' => [['minutesAbsent' => ''], null],
    'missing' => [[], null],
]);

it('rejects a number that is no whole number', function (string $value) {
    // Act & Assert
    Value::nullableInt(['minutesAbsent' => $value], 'minutesAbsent');
})->with(['1.5', '1e3', ' 1', 'one'])->throws(InvalidResponseException::class, 'minutesAbsent');

it('reads a day at midnight', function () {
    // Act & Assert
    expect(Value::date(['entryDate' => '2026-01-05'], 'entryDate')->toDateTimeString())->toBe('2026-01-05 00:00:00')
        ->and(Value::nullableDate(['endDate' => '2026-01-06'], 'endDate')?->toDateString())->toBe('2026-01-06')
        ->and(Value::nullableDate(['endDate' => ''], 'endDate'))->toBeNull()
        ->and(Value::nullableDate([], 'endDate'))->toBeNull();
});

it('rejects a day that is missing or no day', function (Closure $read) {
    // Act & Assert
    $read();
})->with([
    'missing' => [fn () => Value::date([], 'entryDate')],
    'empty' => [fn () => Value::date(['entryDate' => ''], 'entryDate')],
    'a text' => [fn () => Value::nullableDate(['entryDate' => 'tomorrow'], 'entryDate')],
    'another format' => [fn () => Value::nullableDate(['entryDate' => '05.01.2026'], 'entryDate')],
    'with a time' => [fn () => Value::nullableDate(['entryDate' => '2026-01-05T10:00:00'], 'entryDate')],
    'a day that does not exist' => [fn () => Value::nullableDate(['entryDate' => '2026-02-30'], 'entryDate')],
    'a month that does not exist' => [fn () => Value::nullableDate(['entryDate' => '2026-13-01'], 'entryDate')],
])->throws(InvalidResponseException::class, 'entryDate');

it('reads a point in time in the forms Vertec returns it in', function (array $data, ?string $expected) {
    // Act & Assert
    expect(Value::nullableDateTime($data, 'modifiedDateTime')?->toDateTimeString())->toBe($expected);
})->with([
    'with T' => [['modifiedDateTime' => '2026-12-10T14:03:22'], '2026-12-10 14:03:22'],
    'with a space' => [['modifiedDateTime' => '2026-12-10 14:03:22'], '2026-12-10 14:03:22'],
    'without seconds' => [['modifiedDateTime' => '2026-12-10T14:03'], '2026-12-10 14:03:00'],
    'a day only' => [['modifiedDateTime' => '2026-12-10'], '2026-12-10 00:00:00'],
    'empty' => [['modifiedDateTime' => ''], null],
    'missing' => [[], null],
]);

it('rejects a point in time that is none', function (string $value) {
    // Act & Assert
    Value::nullableDateTime(['modifiedDateTime' => $value], 'modifiedDateTime');
})->with(['yesterday', '10.12.2026 14:03', '2026-12-10T', 'now', '2026-02-30T10:00:00', '2026-12-10T25:00:00', '2026-12-10T10:61:00'])->throws(InvalidResponseException::class, 'modifiedDateTime');

it('reads the object id a link member points to', function (array $data, ?string $expected) {
    // Act & Assert
    expect(Value::nullableReference($data, 'projectmanager'))->toBe($expected);
})->with([
    'as a text' => [['projectmanager' => '301'], '301'],
    'as an object reference' => [['projectmanager' => ['objref' => '301']], '301'],
    'as a list of references' => [['projectmanager' => ['objlist' => ['objref' => '301']]], '301'],
    'in another case' => [['Projectmanager' => ['objref' => '301']], '301'],
    'empty reference' => [['projectmanager' => ['objref' => '']], null],
    'empty' => [['projectmanager' => ''], null],
    'missing' => [[], null],
]);

it('requires the object id of a link member that every object has', function () {
    // Act & Assert
    expect(Value::reference(['user' => ['objref' => '301']], 'user'))->toBe('301')
        ->and(fn () => Value::reference(['user' => ['objref' => '']], 'user'))->toThrow(InvalidResponseException::class, 'user');
});

it('reads the custom fields by name and an empty one as null', function () {
    // Act & Assert
    expect(Value::customFields(['customFields' => ['A' => 'Text', 'B' => '', 'C' => ['nested' => 'x'], 'D' => null]]))
        ->toBe(['A' => 'Text', 'B' => null, 'C' => null, 'D' => null])
        ->and(Value::customFields([]))->toBe([])
        ->and(Value::customFields(['customFields' => 'no list']))->toBe([]);
});

it('keeps every member but the object id and the custom fields', function () {
    // Act & Assert
    expect(Value::members(['objid' => '1', 'code' => 'A', 'active' => '', 'customFields' => ['A' => 'Text']]))
        ->toBe(['code' => 'A', 'active' => '']);
});

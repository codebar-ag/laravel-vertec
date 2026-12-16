<?php

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

it('reads a point in time in the time zone of the Vertec instance', function () {
    config()->set('vertec.timezone', 'Europe/Zurich');

    $dateTime = Value::nullableDateTime(['modifiedDateTime' => '2026-12-10T14:03:22'], 'modifiedDateTime');

    expect($dateTime?->timezoneName)->toBe('Europe/Zurich')
        ->and($dateTime?->toDateTimeString())->toBe('2026-12-10 14:03:22')
        ->and($dateTime?->utc()->toDateTimeString())->toBe('2026-12-10 13:03:22');
});

it('reads a point in time in the time zone of the application when none is configured', function () {
    $dateTime = Value::nullableDateTime(['modifiedDateTime' => '2026-12-10T14:03:22'], 'modifiedDateTime');

    expect($dateTime?->timezoneName)->toBe(date_default_timezone_get())
        ->and($dateTime?->toDateTimeString())->toBe('2026-12-10 14:03:22');
});

it('reads a whole number that every object has', function () {
    expect(Value::int(['priority' => '3'], 'priority'))->toBe(3)
        ->and(Value::int(['kind' => '0'], 'kind'))->toBe(0);
});

it('rejects a whole number that is missing or no number', function (array $data) {
    Value::int($data, 'kind');
})->with([
    'missing' => [[]],
    'empty' => [['kind' => '']],
    'no number' => [['kind' => 'one']],
])->throws(InvalidResponseException::class);

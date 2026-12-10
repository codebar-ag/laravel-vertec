<?php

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

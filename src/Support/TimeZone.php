<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use DateTimeZone;

/** @internal */
final class TimeZone
{
    public static function vertec(): DateTimeZone
    {
        $timeZone = config('vertec.timezone');

        return new DateTimeZone(is_string($timeZone) && $timeZone !== '' ? $timeZone : date_default_timezone_get());
    }
}

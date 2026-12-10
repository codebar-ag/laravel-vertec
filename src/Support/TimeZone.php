<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use DateTimeZone;

/**
 * The time zone the Vertec instance keeps its points in time in.
 *
 * Vertec returns and compares a point in time without a time zone, as the wall clock of the instance.
 *
 * @internal
 */
final class TimeZone
{
    /** The configured time zone (vertec.timezone), the time zone of the application when none is configured. */
    public static function vertec(): DateTimeZone
    {
        $timeZone = config('vertec.timezone');

        return new DateTimeZone(is_string($timeZone) && $timeZone !== '' ? $timeZone : date_default_timezone_get());
    }
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use Illuminate\Support\Arr;

/** @internal */
final class Value
{
    public const string CUSTOM_FIELDS = 'customFields';

    private const string ISO_8601_DATE = '/^(\d{4})-(\d{2})-(\d{2})$/';

    private const string ISO_8601_DATE_WITH_OPTIONAL_TIME_AND_ZONE = '/^(\d{4})-(\d{2})-(\d{2})([T ]([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d+)?)?)?(Z|[+-]([01]\d|2[0-3]):?[0-5]\d)?$/';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    public static function customFields(array $data): array
    {
        $fields = Arr::get($data, self::CUSTOM_FIELDS);

        return collect(is_array($fields) ? $fields : [])
            ->mapWithKeys(fn (mixed $value, int|string $name): array => [(string) $name => is_string($value) && $value !== '' ? $value : null])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function members(array $data): array
    {
        return array_diff_key($data, ['objid' => true, self::CUSTOM_FIELDS => true]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function string(array $data, string $key): string
    {
        return self::nullableString($data, $key) ?? throw InvalidResponseException::missing($key);
    }

    /** @param  array<string, mixed>  $data */
    public static function nullableString(array $data, string $key): ?string
    {
        $value = Arr::get($data, $key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function bool(array $data, string $key): bool
    {
        return self::nullableBool($data, $key) ?? throw InvalidResponseException::missing($key);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function nullableBool(array $data, string $key): ?bool
    {
        $value = self::nullableString($data, $key);

        return match ($value) {
            null => null,
            '1', 'Y' => true,
            '0', 'N' => false,
            default => throw InvalidResponseException::invalid($key, $value),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function int(array $data, string $key): int
    {
        return self::nullableInt($data, $key) ?? throw InvalidResponseException::missing($key);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function nullableInt(array $data, string $key): ?int
    {
        $value = self::nullableString($data, $key);

        if ($value === null) {
            return null;
        }

        if (preg_match('/^-?\d+$/', $value) !== 1) {
            throw InvalidResponseException::invalid($key, $value);
        }

        return (int) $value;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function date(array $data, string $key): CarbonImmutable
    {
        return self::nullableDate($data, $key) ?? throw InvalidResponseException::missing($key);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function nullableDate(array $data, string $key): ?CarbonImmutable
    {
        $value = self::nullableString($data, $key);

        if ($value === null) {
            return null;
        }

        if (! self::isDayOfTheCalendar(self::ISO_8601_DATE, $value)) {
            throw InvalidResponseException::invalid($key, $value);
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?? throw InvalidResponseException::invalid($key, $value);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function nullableDateTime(array $data, string $key): ?CarbonImmutable
    {
        $value = self::nullableString($data, $key);

        if ($value === null) {
            return null;
        }

        if (! self::isDayOfTheCalendar(self::ISO_8601_DATE_WITH_OPTIONAL_TIME_AND_ZONE, $value)) {
            throw InvalidResponseException::invalid($key, $value);
        }

        return CarbonImmutable::parse($value, TimeZone::vertec());
    }

    /** @param  array<string, mixed>  $data */
    public static function nullableReference(array $data, string $key): ?string
    {
        $data = array_change_key_case($data);
        $key = strtolower($key);

        return collect([$key, $key.'.objref', $key.'.objlist.objref'])
            ->map(fn (string $path): ?string => self::nullableString($data, $path))
            ->first(fn (?string $id): bool => $id !== null);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function reference(array $data, string $key): string
    {
        return self::nullableReference($data, $key) ?? throw InvalidResponseException::missing($key);
    }

    private static function isDayOfTheCalendar(string $pattern, string $value): bool
    {
        if (preg_match($pattern, $value, $parts) !== 1) {
            return false;
        }

        [, $year, $month, $day] = $parts;

        return checkdate((int) $month, (int) $day, (int) $year);
    }
}

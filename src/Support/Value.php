<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use Carbon\CarbonImmutable;
use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use Illuminate\Support\Arr;

/**
 * Reads the members of a returned object as the type they have in the Vertec class model.
 *
 * A member that Vertec may leave empty is read as null, a member that every object has is required.
 *
 * @internal
 */
final class Value
{
    /** The key the custom fields of an object are kept under, by their name. */
    public const string CUSTOM_FIELDS = 'customFields';

    /**
     * The custom fields that were asked for, by name. A custom field without a value is null.
     *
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
     * Every returned member as Vertec returned it, without the object id and the custom fields, which have a property of their own.
     *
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

    /** @param array<string, mixed> $data */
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

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw InvalidResponseException::invalid($key, $value);
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?? throw InvalidResponseException::invalid($key, $value);
    }

    /**
     * A point in time, which Vertec returns in ISO 8601 ("2026-11-05T14:03:22").
     *
     * Vertec returns it without a time zone, so it is read in the time zone of the Vertec instance.
     *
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

        $pattern = '/^(\d{4})-(\d{2})-(\d{2})([T ]([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d+)?)?)?(Z|[+-]([01]\d|2[0-3]):?[0-5]\d)?$/';

        if (preg_match($pattern, $value, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw InvalidResponseException::invalid($key, $value);
        }

        return CarbonImmutable::parse($value, TimeZone::vertec());
    }

    /**
     * The object id a link member points to. Vertec returns the name of a link member in lower case.
     *
     * @param  array<string, mixed>  $data
     */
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
}

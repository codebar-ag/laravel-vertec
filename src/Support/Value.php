<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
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

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (InvalidFormatException) {
            $date = null;
        }

        return $date ?? throw InvalidResponseException::invalid($key, $value);
    }

    /**
     * A point in time, which Vertec returns in ISO 8601 ("2026-11-05T14:03:22").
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

        if (preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?)?(Z|[+-]\d{2}:?\d{2})?$/', $value) !== 1) {
            throw InvalidResponseException::invalid($key, $value);
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            throw InvalidResponseException::invalid($key, $value);
        }
    }

    /**
     * The object id a link member points to. Vertec answers with the English member name, whatever name was asked for.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     */
    public static function nullableReference(array $data, array $keys): ?string
    {
        $data = array_change_key_case($data);

        return collect($keys)
            ->map(strtolower(...))
            ->flatMap(fn (string $key): array => [$key, $key.'.objref', $key.'.objlist.objref'])
            ->map(fn (string $path): ?string => self::nullableString($data, $path))
            ->first(fn (?string $id): bool => $id !== null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     *
     * @throws InvalidResponseException
     */
    public static function reference(array $data, array $keys): string
    {
        return self::nullableReference($data, $keys) ?? throw InvalidResponseException::missing($keys[0] ?? '');
    }
}

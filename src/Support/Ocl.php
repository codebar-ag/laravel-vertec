<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use DateTimeInterface;
use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Builds the OCL expressions of a query, so that a filter value can never change the expression it is put into.
 *
 * @internal
 */
final class Ocl
{
    /**
     * All objects of a class, restricted to those that meet every condition.
     *
     * A condition that is null belongs to a filter that is not set and is left out.
     *
     * @param  array<int, string|null>  $conditions
     */
    public static function select(string $class, array $conditions): string
    {
        $condition = self::allOf(...$conditions);

        return $condition === null ? $class : $class.'->select('.$condition.')';
    }

    /** Every one of the conditions is met. Null when there is no condition. */
    public static function allOf(?string ...$conditions): ?string
    {
        return self::join(' and ', $conditions);
    }

    /** At least one of the conditions is met. Null when there is no condition. */
    public static function anyOf(?string ...$conditions): ?string
    {
        return self::join(' or ', $conditions);
    }

    /** The member is the object with this id. Null when no id is given. */
    public static function whereId(string $member, ?string $id): ?string
    {
        return $id === null ? null : $member.' = '.self::id($id);
    }

    /** The member is exactly this text. Null when no text is given. */
    public static function whereString(string $member, ?string $value): ?string
    {
        return $value === null ? null : $member.' = '.self::string($value);
    }

    /** The member is on or before this day. Null when no day is given. */
    public static function whereOnOrBefore(string $member, ?DateTimeInterface $date): ?string
    {
        return $date === null ? null : $member.' <= '.self::date($date);
    }

    /** The member is on or after this day. Null when no day is given. */
    public static function whereOnOrAfter(string $member, ?DateTimeInterface $date): ?string
    {
        return $date === null ? null : $member.' >= '.self::date($date);
    }

    /** The member has no value. */
    public static function whereEmpty(string $member): string
    {
        return $member.".asString = ''";
    }

    /** The boolean member is set (true) or not set (false). Null when neither is asked for. */
    public static function whereFlag(string $member, ?bool $state): ?string
    {
        return match ($state) {
            null => null,
            true => $member,
            false => 'not '.$member,
        };
    }

    public static function date(DateTimeInterface $date): string
    {
        return 'encodeDate('.$date->format('Y,n,j').')';
    }

    public static function id(string $id): string
    {
        if (! ctype_digit($id)) {
            throw new InvalidArgumentException('A Vertec object id consists of digits only, "'.$id.'" given.');
        }

        return $id;
    }

    public static function string(string $value): string
    {
        if (preg_match('/[\'\x00-\x1F]/', $value) === 1) {
            throw new InvalidArgumentException('A filter text must not contain a single quote or a control character.');
        }

        return "'".$value."'";
    }

    /**
     * Each condition in its own brackets, so that none of them can change how the others are read.
     *
     * @param  array<array-key, string|null>  $conditions
     */
    private static function join(string $operator, array $conditions): ?string
    {
        $conditions = Arr::whereNotNull($conditions);

        if ($conditions === []) {
            return null;
        }

        return '('.implode(')'.$operator.'(', $conditions).')';
    }
}

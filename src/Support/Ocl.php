<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use DateTimeImmutable;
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

    /**
     * A page of the objects: at most as many as the limit, after as many as the offset are skipped.
     *
     * The objects are put in the order of their object id first, so that a page holds the same objects every time
     * and no object is in two pages. A page that starts after the last object is empty.
     */
    public static function page(string $ocl, ?int $limit, int $offset = 0): string
    {
        if ($offset < 0) {
            throw new InvalidArgumentException('An offset must not be below zero, '.$offset.' given.');
        }

        if ($limit === null) {
            if ($offset > 0) {
                throw new InvalidArgumentException('An offset needs a limit.');
            }

            return $ocl;
        }

        if ($limit < 1) {
            throw new InvalidArgumentException('A limit must be at least 1, '.$limit.' given.');
        }

        return sprintf('%s->orderby(objid)->subSequence(%d, %d)', $ocl, $offset + 1, $offset + $limit);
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
        if ($id === null) {
            return null;
        }

        return sprintf('%s = %s', $member, self::id($id));
    }

    /**
     * The member is the object with one of these ids. Null when no id is given.
     *
     * @param  array<int, string>  $ids
     */
    public static function whereIdIn(string $member, array $ids): ?string
    {
        return self::anyOf(...array_map(fn (string $id): ?string => self::whereId($member, $id), array_values(array_unique($ids))));
    }

    /**
     * The member is exactly this text. Null when no text is given.
     *
     * An empty text is rejected: a member without a value is not equal to '' in Vertec, so it would find nothing.
     */
    public static function whereString(string $member, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw new InvalidArgumentException('A filter text must not be empty, pass null to leave the filter out.');
        }

        return sprintf('%s = %s', $member, self::string($value));
    }

    /**
     * The member is exactly one of these texts. Null when no text is given.
     *
     * @param  array<int, string>  $values
     */
    public static function whereStringIn(string $member, array $values): ?string
    {
        return self::anyOf(...array_map(fn (string $value): ?string => self::whereString($member, $value), array_values(array_unique($values))));
    }

    /** The member is this whole number. Null when no number is given. */
    public static function whereInt(string $member, ?int $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return sprintf('%s = %d', $member, $value);
    }

    /**
     * The text member contains this text, upper and lower case are told apart. Null when no text is given.
     *
     * "%" (any text) and "_" (any single character) in the text are wildcards of Vertec.
     * An empty text is rejected: it would find every object whose member has a value.
     */
    public static function whereContains(string $member, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw new InvalidArgumentException('A filter text must not be empty, pass null to leave the filter out.');
        }

        return sprintf('%s->sqlLike(%s)', $member, self::string('%'.$value.'%'));
    }

    /** The member is on or before this day. Null when no day is given. */
    public static function whereOnOrBefore(string $member, ?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return sprintf('%s <= %s', $member, self::date($date));
    }

    /** The member is on or after this day. Null when no day is given. */
    public static function whereOnOrAfter(string $member, ?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return sprintf('%s >= %s', $member, self::date($date));
    }

    /** The member is at or after this point in time. Null when none is given. */
    public static function whereAtOrAfter(string $member, ?DateTimeInterface $dateTime): ?string
    {
        if ($dateTime === null) {
            return null;
        }

        return sprintf('%s->dateToFloat >= %s', $member, self::dateTime($dateTime));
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

    /**
     * The object the member refers to is of this class (true) or is not (false). Null when neither is asked for.
     *
     * A member that refers to no object is not of the class.
     */
    public static function whereKindOf(string $member, string $class, ?bool $state): ?string
    {
        return self::whereFlag(sprintf('%s.oclIsKindOf(%s)', $member, $class), $state);
    }

    /**
     * Every one of the custom fields (Zusatzfelder) has the value given for it. Null when no field is given.
     *
     * A custom field is compared as the text Vertec returns for it, whatever type the field has:
     * a text is the value the field is exactly, true and false are the "Y" and "N" of a yes/no field,
     * and null is a field without a value.
     *
     * @param  array<array-key, string|bool|null>  $values  The value of each field, by the name of the field. A value without a name is rejected.
     */
    public static function whereCustomFields(array $values): ?string
    {
        $conditions = [];

        foreach ($values as $name => $value) {
            if (! is_string($name) || $name === '') {
                throw new InvalidArgumentException('A custom field is filtered by its name, as the key of its value.');
            }

            if ($value === '') {
                throw new InvalidArgumentException('A filter text must not be empty, pass null for a custom field without a value.');
            }

            $text = match ($value) {
                true => 'Y',
                false => 'N',
                null => '',
                default => $value,
            };

            $conditions[] = sprintf('%s = %s', self::customField($name), self::string($text));
        }

        return self::allOf(...$conditions);
    }

    /** The value of a custom field (Zusatzfeld) as a text, whatever type the field has. */
    public static function customField(string $name): string
    {
        return 'customFieldAsString('.self::string($name).')';
    }

    public static function date(DateTimeInterface $date): string
    {
        return 'encodeDate('.$date->format('Y,n,j').')';
    }

    /**
     * A point in time as the number Vertec counts it in: the days since 30 December 1899, the time of day as the fraction.
     *
     * OCL has no way to write a date with a time, so both sides are compared as this number.
     * Vertec counts in its own wall clock, so the point in time is converted to the time zone of the Vertec instance first.
     *
     * The fraction is rounded down: rounded up, the number would lie after the second it stands for,
     * and an object that was changed in exactly that second would not be found.
     */
    public static function dateTime(DateTimeInterface $dateTime): string
    {
        $dateTime = DateTimeImmutable::createFromInterface($dateTime)->setTimezone(TimeZone::vertec());

        $days = intdiv(gmmktime(0, 0, 0, (int) $dateTime->format('n'), (int) $dateTime->format('j'), (int) $dateTime->format('Y')) - gmmktime(0, 0, 0, 12, 30, 1899), 86400);
        $seconds = (int) $dateTime->format('G') * 3600 + (int) $dateTime->format('i') * 60 + (int) $dateTime->format('s');

        return sprintf('%d.%06d', $days, intdiv($seconds * 1_000_000, 86400));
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

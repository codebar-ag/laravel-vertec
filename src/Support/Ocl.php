<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Arr;

/** @internal */
final class Ocl
{
    private const int SECONDS_PER_DAY = 86400;

    /** @param  array<int, string|null>  $conditions */
    public static function select(string $class, array $conditions): string
    {
        $condition = self::allOf(...$conditions);

        return $condition === null ? $class : $class.'->select('.$condition.')';
    }

    public static function page(string $ocl, ?int $limit, int $offset = 0): string
    {
        if ($offset < 0) {
            throw InvalidFilterException::negativeOffset($offset);
        }

        if ($limit === null && $offset > 0) {
            throw InvalidFilterException::offsetWithoutLimit();
        }

        if ($limit === null) {
            return $ocl;
        }

        if ($limit < 1) {
            throw InvalidFilterException::limitBelowOne($limit);
        }

        return sprintf('%s->orderby(objid)->subSequence(%d, %d)', $ocl, $offset + 1, $offset + $limit);
    }

    public static function allOf(?string ...$conditions): ?string
    {
        return self::join(' and ', $conditions);
    }

    public static function anyOf(?string ...$conditions): ?string
    {
        return self::join(' or ', $conditions);
    }

    public static function whereId(string $member, ?string $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return sprintf('%s = %s', $member, self::id($id));
    }

    /** @param  array<int, string>  $ids */
    public static function whereIdIn(string $member, array $ids): ?string
    {
        return self::anyOf(...array_map(fn (string $id): ?string => self::whereId($member, $id), array_values(array_unique($ids))));
    }

    public static function whereString(string $member, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw InvalidFilterException::emptyText();
        }

        return sprintf('%s = %s', $member, self::string($value));
    }

    /** @param  array<int, string>  $values */
    public static function whereStringIn(string $member, array $values): ?string
    {
        return self::anyOf(...array_map(fn (string $value): ?string => self::whereString($member, $value), array_values(array_unique($values))));
    }

    public static function whereInt(string $member, ?int $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return sprintf('%s = %d', $member, $value);
    }

    public static function whereContains(string $member, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw InvalidFilterException::emptyText();
        }

        return sprintf('%s->sqlLike(%s)', $member, self::string('%'.$value.'%'));
    }

    public static function whereOnOrBefore(string $member, ?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return sprintf('%s <= %s', $member, self::date($date));
    }

    public static function whereOnOrAfter(string $member, ?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return sprintf('%s >= %s', $member, self::date($date));
    }

    public static function whereAtOrAfter(string $member, ?DateTimeInterface $dateTime): ?string
    {
        if ($dateTime === null) {
            return null;
        }

        return sprintf('%s->dateToFloat >= %s', $member, self::dateTime($dateTime));
    }

    public static function whereEmpty(string $member): string
    {
        return $member.".asString = ''";
    }

    public static function whereFlag(string $member, ?bool $state): ?string
    {
        return match ($state) {
            null => null,
            true => $member,
            false => 'not '.$member,
        };
    }

    public static function whereKindOf(string $member, string $class, ?bool $state): ?string
    {
        return self::whereFlag($member.'.'.self::isKindOf($class), $state);
    }

    public static function isKindOf(string $class): string
    {
        return sprintf('oclIsKindOf(%s)', $class);
    }

    public static function membersOf(string $groups, string $members, string $id): string
    {
        return sprintf('%s->select(objid = %s).%s', $groups, self::id($id), $members);
    }

    public static function whereMemberOf(string $member, string $groupClass, string $members, ?string $id): ?string
    {
        if ($id === null) {
            return null;
        }

        $isTheGroupItself = self::whereId($member.'.objid', $id);
        $isMemberOfTheGroup = sprintf('%s->includes(%s)', self::membersOf($groupClass.'.allInstances', $members, $id), $member);

        return self::anyOf($isTheGroupItself, $isMemberOfTheGroup);
    }

    /** @param  array<array-key, mixed>  $values */
    public static function whereCustomFields(array $values): ?string
    {
        return self::allOf(...array_map(self::whereCustomField(...), array_keys($values), $values));
    }

    private static function whereCustomField(int|string $name, mixed $value): string
    {
        if (! is_string($name) || $name === '') {
            throw InvalidFilterException::customFieldWithoutName();
        }

        if (! is_string($value) && ! is_bool($value) && $value !== null) {
            throw InvalidFilterException::customFieldValue($name, $value);
        }

        if ($value === '') {
            throw InvalidFilterException::emptyCustomFieldText();
        }

        return sprintf('%s = %s', self::customField($name), self::string(self::customFieldText($value)));
    }

    private static function customFieldText(string|bool|null $value): string
    {
        return match ($value) {
            true => 'Y',
            false => 'N',
            null => '',
            default => $value,
        };
    }

    public static function customField(string $name): string
    {
        return 'customFieldAsString('.self::string($name).')';
    }

    public static function date(DateTimeInterface $date): string
    {
        return 'encodeDate('.$date->format('Y,n,j').')';
    }

    public static function dateTime(DateTimeInterface $dateTime): string
    {
        $inVertecTimeZone = DateTimeImmutable::createFromInterface($dateTime)->setTimezone(TimeZone::vertec());

        return sprintf('%d.%06d', self::daysSinceVertecDayZero($inVertecTimeZone), self::millionthsOfDayRoundedDown($inVertecTimeZone));
    }

    private static function daysSinceVertecDayZero(DateTimeImmutable $dateTime): int
    {
        $midnight = gmmktime(0, 0, 0, (int) $dateTime->format('n'), (int) $dateTime->format('j'), (int) $dateTime->format('Y'));
        $vertecDayZero = gmmktime(0, 0, 0, 12, 30, 1899);

        return intdiv($midnight - $vertecDayZero, self::SECONDS_PER_DAY);
    }

    private static function millionthsOfDayRoundedDown(DateTimeImmutable $dateTime): int
    {
        $secondsSinceMidnight = (int) $dateTime->format('G') * 3600 + (int) $dateTime->format('i') * 60 + (int) $dateTime->format('s');

        return intdiv($secondsSinceMidnight * 1_000_000, self::SECONDS_PER_DAY);
    }

    public static function id(string $id): string
    {
        if (! ctype_digit($id)) {
            throw InvalidFilterException::objectId($id);
        }

        return $id;
    }

    public static function string(string $value): string
    {
        if (preg_match('/[\'\x00-\x1F]/', $value) === 1) {
            throw InvalidFilterException::unsafeText();
        }

        return "'".$value."'";
    }

    /** @param  array<array-key, string|null>  $conditions */
    private static function join(string $operator, array $conditions): ?string
    {
        $conditions = Arr::whereNotNull($conditions);

        if ($conditions === []) {
            return null;
        }

        return '('.implode(')'.$operator.'(', $conditions).')';
    }
}

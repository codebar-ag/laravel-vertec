<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use DateTimeInterface;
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
     * @param  array<int, string>  $conditions
     */
    public static function select(string $class, array $conditions): string
    {
        if ($conditions === []) {
            return $class;
        }

        return $class.'->select('.implode(' and ', array_map(fn (string $condition): string => '('.$condition.')', $conditions)).')';
    }

    public static function date(DateTimeInterface $date): string
    {
        return 'encodeDate('.(int) $date->format('Y').','.(int) $date->format('n').','.(int) $date->format('j').')';
    }

    public static function id(string|int $id): string
    {
        $id = (string) $id;

        if ($id === '' || ! ctype_digit($id)) {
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
}

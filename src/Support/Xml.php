<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use InvalidArgumentException;

/** @internal */
final class Xml
{
    public static function envelope(string $body): string
    {
        return '<Envelope><Body>'.$body.'</Body></Envelope>';
    }

    public static function element(string $name, mixed $value): string
    {
        self::assertName($name);

        if ($value === null) {
            return '<'.$name.'/>';
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                return implode('', array_map(fn (mixed $entry): string => self::element($name, $entry), $value));
            }

            return '<'.$name.'>'.self::elements($value).'</'.$name.'>';
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (! is_scalar($value)) {
            throw new InvalidArgumentException('The value of the element "'.$name.'" must be a scalar, an array or null.');
        }

        return '<'.$name.'>'.self::escape((string) $value).'</'.$name.'>';
    }

    /** @param array<mixed> $fields */
    public static function elements(array $fields): string
    {
        $xml = '';

        foreach ($fields as $name => $value) {
            $xml .= self::element((string) $name, $value);
        }

        return $xml;
    }

    public static function escape(string $value): string
    {
        return str_replace("\x1E", '&#30;', htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    }

    private static function assertName(string $name): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/', $name) !== 1) {
            throw new InvalidArgumentException('"'.$name.'" is not a valid XML element name.');
        }
    }
}

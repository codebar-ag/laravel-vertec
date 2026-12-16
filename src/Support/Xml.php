<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use CodebarAg\Vertec\Exceptions\InvalidFilterException;

/** @internal */
final class Xml
{
    public static function envelope(string $body): string
    {
        return '<Envelope><Body>'.$body.'</Body></Envelope>';
    }

    /**
     * An element that holds a text, which is escaped.
     *
     * @throws InvalidFilterException
     */
    public static function element(string $name, string $text): string
    {
        return '<'.$name.'>'.self::escape($text).'</'.$name.'>';
    }

    /** @throws InvalidFilterException */
    private static function escape(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            throw InvalidFilterException::invalidEncoding();
        }

        return str_replace("\x1E", '&#30;', htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    }
}

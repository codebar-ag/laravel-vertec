<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

/** @internal */
final class Xml
{
    public static function envelope(string $body): string
    {
        return '<Envelope><Body>'.$body.'</Body></Envelope>';
    }

    /** An element that holds a text, which is escaped. */
    public static function element(string $name, string $text): string
    {
        return '<'.$name.'>'.self::escape($text).'</'.$name.'>';
    }

    private static function escape(string $text): string
    {
        return str_replace("\x1E", '&#30;', htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    }
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Support;

use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use SimpleXMLElement;

/** @internal */
final class Xml
{
    private const string FAULT = 'Fault';

    public static function envelope(string $body): string
    {
        return '<Envelope><Body>'.$body.'</Body></Envelope>';
    }

    /** @throws InvalidFilterException */
    public static function element(string $name, string $text): string
    {
        return '<'.$name.'>'.self::escape($text).'</'.$name.'>';
    }

    public static function message(string $body): ?SimpleXMLElement
    {
        if (trim($body) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $envelope = simplexml_load_string($body);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($envelope === false) {
            return null;
        }

        $messages = $envelope->xpath('/*/*[local-name()="Body"]/*') ?: [];

        return $messages[0] ?? null;
    }

    public static function isAnswer(?SimpleXMLElement $message): bool
    {
        return $message !== null && $message->getName() !== self::FAULT;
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

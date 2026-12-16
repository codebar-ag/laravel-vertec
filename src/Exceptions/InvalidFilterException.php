<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Exceptions;

use InvalidArgumentException;

/**
 * A filter holds a value that cannot be sent to Vertec. It is thrown before the request is sent.
 */
final class InvalidFilterException extends InvalidArgumentException
{
    public static function negativeOffset(int $offset): self
    {
        return new self('An offset must not be below zero, '.$offset.' given.');
    }

    public static function offsetWithoutLimit(): self
    {
        return new self('An offset needs a limit.');
    }

    public static function limitBelowOne(int $limit): self
    {
        return new self('A limit must be at least 1, '.$limit.' given.');
    }

    public static function emptyText(): self
    {
        return new self('A filter text must not be empty, pass null to leave the filter out.');
    }

    public static function emptyCustomFieldText(): self
    {
        return new self('A filter text must not be empty, pass null for a custom field without a value.');
    }

    public static function customFieldWithoutName(): self
    {
        return new self('A custom field is filtered by its name, as the key of its value.');
    }

    public static function customFieldValue(string $name, mixed $value): self
    {
        return new self('The custom field "'.$name.'" is filtered by a text, true, false or null, '.get_debug_type($value).' given.');
    }

    public static function objectId(string $id): self
    {
        return new self('A Vertec object id consists of digits only, "'.$id.'" given.');
    }

    public static function unsafeText(): self
    {
        return new self('A filter text must not contain a single quote or a control character.');
    }

    public static function invalidEncoding(): self
    {
        return new self('A text that is sent to Vertec must be valid UTF-8.');
    }
}

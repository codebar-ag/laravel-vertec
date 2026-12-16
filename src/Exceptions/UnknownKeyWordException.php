<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Exceptions;

use InvalidArgumentException;

/**
 * A translation was asked for a key word it has no name for.
 */
final class UnknownKeyWordException extends InvalidArgumentException
{
    public function __construct(public readonly string $translation, public readonly string $key, string $message)
    {
        parent::__construct($message);
    }

    /** @param class-string $translation */
    public static function forMember(string $translation, string $key): self
    {
        return new self($translation, $key, class_basename($translation).' has no member for the key word "'.$key.'".');
    }

    /** @param class-string $translation */
    public static function forClass(string $translation, string $key): self
    {
        return new self($translation, $key, class_basename($translation).' has no class for the key word "'.$key.'".');
    }
}

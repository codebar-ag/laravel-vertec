<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Exceptions;

use CodebarAg\Vertec\Enums\Language;
use InvalidArgumentException;

/**
 * The configured language (vertec.language) is none Vertec names its class model in.
 */
final class InvalidLanguageException extends InvalidArgumentException
{
    public static function for(mixed $language): self
    {
        return new self(sprintf(
            'The Vertec language must be one of "%s", "%s" given.',
            implode('", "', array_map(fn (Language $case): string => $case->value, Language::cases())),
            is_scalar($language) ? (string) $language : get_debug_type($language),
        ));
    }
}

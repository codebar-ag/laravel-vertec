<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Exceptions;

use RuntimeException;

/**
 * Vertec returned an object without a value that every object of its class has.
 */
final class InvalidResponseException extends RuntimeException
{
    public function __construct(public readonly string $member, string $message)
    {
        parent::__construct($message);
    }

    public static function missing(string $member): self
    {
        return new self($member, 'Vertec returned no value for the required member "'.$member.'".');
    }

    public static function invalid(string $member, string $value): self
    {
        return new self($member, 'Vertec returned "'.$value.'" for the member "'.$member.'", which is not a valid value.');
    }
}

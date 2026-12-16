<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Enums;

/**
 * The languages a Vertec instance can name its class model in.
 *
 * The backing value is what vertec.language (VERTEC_LANGUAGE) holds.
 */
enum Language: string
{
    case English = 'en';
    case German = 'de';

    public function label(): string
    {
        return match ($this) {
            self::English => 'English',
            self::German => 'German',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::English => 'blue',
            self::German => 'gray',
        };
    }
}

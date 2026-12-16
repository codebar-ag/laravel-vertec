<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Enums;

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

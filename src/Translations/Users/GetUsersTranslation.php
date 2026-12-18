<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations\Users;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Translations\Translation;

/** @internal */
final class GetUsersTranslation extends Translation
{
    public static function key(string $key, Language $language): string
    {
        return match ($key) {
            'name' => match ($language) {
                Language::English => 'name',
                Language::German => 'name',
            },
            'abbreviation' => match ($language) {
                Language::English => 'abbreviation',
                Language::German => 'kuerzel',
            },
            'correspondenceEmail' => match ($language) {
                Language::English => 'correspondenceEmail',
                Language::German => 'briefEmail',
            },
            'active' => match ($language) {
                Language::English => 'active',
                Language::German => 'aktiv',
            },
            'members' => match ($language) {
                Language::English => 'users',
                Language::German => 'benutzer',
            },
            default => throw UnknownKeyWordException::forMember(self::class, $key),
        };
    }

    public static function class(string $key, Language $language): string
    {
        return match ($key) {
            'user' => match ($language) {
                Language::English => 'User',
                Language::German => 'Projektbearbeiter',
            },
            'group' => match ($language) {
                Language::English => 'UserGroup',
                Language::German => 'BenutzerGruppe',
            },
            default => throw UnknownKeyWordException::forClass(self::class, $key),
        };
    }
}

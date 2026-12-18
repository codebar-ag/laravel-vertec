<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations\Absences;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Translations\Translation;

/** @internal */
final class GetAbsencesTranslation extends Translation
{
    public static function key(string $key, Language $language): string
    {
        return match ($key) {
            'user' => match ($language) {
                Language::English => 'user',
                Language::German => 'bearbeiter',
            },
            'typelink' => match ($language) {
                Language::English => 'typelink',
                Language::German => 'typlink',
            },
            'entryDate' => match ($language) {
                Language::English => 'entryDate',
                Language::German => 'datum',
            },
            'endDate' => match ($language) {
                Language::English => 'endDate',
                Language::German => 'bisDatum',
            },
            'minutesAbsent' => match ($language) {
                Language::English => 'minutesAbsent',
                Language::German => 'minutenAbwesend',
            },
            'active' => match ($language) {
                Language::English => 'active',
                Language::German => 'aktiv',
            },
            'modifiedDateTime' => match ($language) {
                Language::English => 'modifiedDateTime',
                Language::German => 'modifiedDateTime',
            },
            'abbreviation' => match ($language) {
                Language::English => 'abbreviation',
                Language::German => 'kuerzel',
            },
            'code' => match ($language) {
                Language::English => 'code',
                Language::German => 'code',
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
            'absence' => match ($language) {
                Language::English => 'Absence',
                Language::German => 'Abwesenheit',
            },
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

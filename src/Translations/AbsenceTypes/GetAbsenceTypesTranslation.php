<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations\AbsenceTypes;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Translations\Translation;

/**
 * The names GetAbsenceTypesRequest asks Vertec with.
 *
 * @internal
 */
final class GetAbsenceTypesTranslation extends Translation
{
    public static function key(string $key, Language $language): string
    {
        return match ($key) {
            'code' => match ($language) {
                Language::English => 'code',
                Language::German => 'code',
            },
            'description' => match ($language) {
                Language::English => 'description',
                Language::German => 'beschrieb',
            },
            'active' => match ($language) {
                Language::English => 'active',
                Language::German => 'aktiv',
            },
            'kind' => match ($language) {
                Language::English => 'kind',
                Language::German => 'art',
            },
            'priority' => match ($language) {
                Language::English => 'priority',
                Language::German => 'priority',
            },
            'remarks' => match ($language) {
                Language::English => 'remarks',
                Language::German => 'bemerkung',
            },
            'creationDateTime' => match ($language) {
                Language::English => 'creationDateTime',
                Language::German => 'creationDateTime',
            },
            'modifiedDateTime' => match ($language) {
                Language::English => 'modifiedDateTime',
                Language::German => 'modifiedDateTime',
            },
            default => throw UnknownKeyWordException::forMember(self::class, $key),
        };
    }

    public static function class(string $key, Language $language): string
    {
        return match ($key) {
            'absencetype' => match ($language) {
                Language::English => 'Absencetype',
                Language::German => 'AbwesenheitsTyp',
            },
            default => throw UnknownKeyWordException::forClass(self::class, $key),
        };
    }
}

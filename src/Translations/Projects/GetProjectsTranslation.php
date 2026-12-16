<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations\Projects;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Translations\Translation;

/**
 * The names GetProjectsRequest asks Vertec with: the members of a project, the abbreviation of its manager and the designation of its type.
 *
 * @internal
 */
final class GetProjectsTranslation extends Translation
{
    public static function key(string $key, Language $language): string
    {
        return match ($key) {
            'code' => match ($language) {
                Language::English => 'code',
                Language::German => 'code',
            },
            'regarding' => match ($language) {
                Language::English => 'regarding',
                Language::German => 'betreffend',
            },
            'description' => match ($language) {
                Language::English => 'description',
                Language::German => 'beschrieb',
            },
            'projectnumber' => match ($language) {
                Language::English => 'projectnumber',
                Language::German => 'projektnummer',
            },
            'docPath' => match ($language) {
                Language::English => 'docPath',
                Language::German => 'dokPfad',
            },
            'projectmanager' => match ($language) {
                Language::English => 'projectmanager',
                Language::German => 'projektleiter',
            },
            'type' => match ($language) {
                Language::English => 'type',
                Language::German => 'typ',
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
            'designation' => match ($language) {
                Language::English => 'designation',
                Language::German => 'bezeichnung',
            },
            default => throw UnknownKeyWordException::forMember(self::class, $key),
        };
    }

    public static function class(string $key, Language $language): string
    {
        return match ($key) {
            'project' => match ($language) {
                Language::English => 'Project',
                Language::German => 'Projekt',
            },
            default => throw UnknownKeyWordException::forClass(self::class, $key),
        };
    }
}

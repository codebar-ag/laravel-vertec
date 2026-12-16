<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\InvalidLanguageException;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;

/**
 * The names of the Vertec class model in every language a Vertec instance can name its model in.
 *
 * Every request has a translation of its own. It is written with English key words and asks Vertec
 * in the configured language (vertec.language).
 * A new language is one more case in Language and one more arm for every key word of every translation.
 *
 * @internal
 */
abstract class Translation
{
    /**
     * The name of a member in a language.
     *
     * @throws UnknownKeyWordException
     */
    abstract public static function key(string $key, Language $language): string;

    /**
     * The name of a class in a language.
     *
     * @throws UnknownKeyWordException
     */
    abstract public static function class(string $key, Language $language): string;

    /**
     * All objects of a class, for the selection of a query: the name of the class in lower case.
     *
     * Vertec reads a class name written as in the model ("Project") as the class itself and only the
     * name in lower case ("project") as all its objects; a type check (oclIsKindOf) takes the class.
     *
     * @throws UnknownKeyWordException
     */
    public static function objects(string $key, Language $language): string
    {
        return strtolower(static::class($key, $language));
    }

    /**
     * The configured language (vertec.language). It is never null: a value that is no language is rejected.
     *
     * @throws InvalidLanguageException
     */
    public static function language(): Language
    {
        $language = config('vertec.language');

        if ($language instanceof Language) {
            return $language;
        }

        return (is_string($language) ? Language::tryFrom($language) : null)
            ?? throw InvalidLanguageException::for($language);
    }

    /**
     * A path from member to member, every member in the language: "typelink.code" is "typlink.code" in German.
     *
     * @throws UnknownKeyWordException
     */
    public static function path(string $path, Language $language): string
    {
        return implode('.', array_map(
            fn (string $key): string => static::key($key, $language),
            explode('.', $path),
        ));
    }

    /**
     * The names the members have in any language, in lower case, with the key word each stands for.
     *
     * Vertec does not tell upper and lower case of a name apart, and an instance can answer in another
     * language than it was asked in, so an answer is read with the names of every language.
     *
     * @param  array<int, string>  $keys
     * @return array<string, string>
     *
     * @throws UnknownKeyWordException
     */
    public static function names(array $keys): array
    {
        $names = [];

        foreach ($keys as $key) {
            foreach (Language::cases() as $language) {
                $names[strtolower(static::key($key, $language))] = $key;
            }
        }

        return $names;
    }
}

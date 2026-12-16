<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Translations;

use CodebarAg\Vertec\Enums\Language;
use CodebarAg\Vertec\Exceptions\InvalidLanguageException;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;

/** @internal */
abstract class Translation
{
    /** @throws UnknownKeyWordException */
    abstract public static function key(string $key, Language $language): string;

    /** @throws UnknownKeyWordException */
    abstract public static function class(string $key, Language $language): string;

    /** @throws UnknownKeyWordException */
    public static function objects(string $key, Language $language): string
    {
        return strtolower(static::class($key, $language));
    }

    /** @throws InvalidLanguageException */
    public static function language(): Language
    {
        $language = config('vertec.language');

        if ($language instanceof Language) {
            return $language;
        }

        return (is_string($language) ? Language::tryFrom($language) : null)
            ?? throw InvalidLanguageException::for($language);
    }

    /** @throws UnknownKeyWordException */
    public static function path(string $path, Language $language): string
    {
        return implode('.', array_map(
            fn (string $key): string => static::key($key, $language),
            explode('.', $path),
        ));
    }

    /**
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

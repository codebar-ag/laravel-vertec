<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests;

use CodebarAg\Vertec\Contracts\Filter;
use CodebarAg\Vertec\Exceptions\InvalidLanguageException;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Support\Xml;
use CodebarAg\Vertec\Translations\Translation;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasXmlBody;

/**
 * @template TFilter of Filter
 */
abstract class QueryRequest extends Request implements HasBody
{
    use HasXmlBody;

    /** The custom field at position 0 is returned as "customField0", and so on. */
    public const string CUSTOM_FIELD_ALIAS = 'customField';

    protected Method $method = Method::POST;

    /** @param  TFilter  $filter */
    public function __construct(protected readonly Filter $filter) {}

    public function resolveEndpoint(): string
    {
        return '/xml';
    }

    /**
     * The translation of this request: it knows the names of its classes and members in every language.
     *
     * @return class-string<Translation>
     */
    abstract protected function translation(): string;

    /**
     * The name of a member in the configured language (vertec.language).
     *
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function key(string $key): string
    {
        return $this->translation()::key($key, Translation::language());
    }

    /**
     * The name of a class in the configured language.
     *
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function class(string $key): string
    {
        return $this->translation()::class($key, Translation::language());
    }

    /**
     * All objects of a class in the configured language, for the selection of a query.
     *
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function objects(string $key): string
    {
        return $this->translation()::objects($key, Translation::language());
    }

    /**
     * A path from member to member in the configured language.
     *
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function path(string $path): string
    {
        return $this->translation()::path($path, Translation::language());
    }

    /** The objects that are asked for, before they are cut to a page. */
    abstract protected function ocl(): string;

    /**
     * The key words of the members that are read for every object, see translation().
     *
     * A member is asked for by its name in the configured language (vertec.language).
     *
     * @return array<int, string>
     */
    abstract protected function members(): array;

    /**
     * The names the members that are asked for can be returned under, in lower case, with the key word each stands for.
     *
     * @return array<string, string>
     */
    public function memberNames(): array
    {
        return $this->translation()::names($this->members());
    }

    /** The number of objects that are asked for at most. Null: all of them. */
    public function limit(): ?int
    {
        return $this->filter->limit;
    }

    /** The number of objects that are skipped before the first one that is asked for. */
    public function offset(): int
    {
        return $this->filter->offset;
    }

    /**
     * OCL expressions that are evaluated for every object, keyed by the name their value is returned under.
     *
     * @return array<string, string>
     */
    protected function expressions(): array
    {
        return [];
    }

    /**
     * The names of the custom fields (Zusatzfelder) that are read for every object, each name once.
     *
     * @return array<int, string>
     */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }

    protected function defaultBody(): string
    {
        return Xml::envelope(
            '<Query>'
            .'<Selection>'.Xml::element('ocl', Ocl::page($this->ocl(), $this->limit(), $this->offset())).'</Selection>'
            .'<Resultdef>'.$this->memberElements().$this->expressionElements().'</Resultdef>'
            .'</Query>'
        );
    }

    private function memberElements(): string
    {
        return collect($this->members())
            ->map(fn (string $key): string => Xml::element('member', $this->key($key)))
            ->implode('');
    }

    private function expressionElements(): string
    {
        return collect($this->expressions())
            ->merge($this->customFieldExpressions())
            ->map(fn (string $ocl, string $alias): string => '<expression>'.Xml::element('alias', $alias).Xml::element('ocl', $ocl).'</expression>')
            ->implode('');
    }

    /**
     * A custom field is not asked for under its own name: Vertec returns a value as an XML element of that name,
     * and a custom field may be named like a member or in a way no element can be named.
     *
     * @return array<string, string>
     */
    private function customFieldExpressions(): array
    {
        return collect($this->customFields())
            ->mapWithKeys(fn (string $name, int $position): array => [self::CUSTOM_FIELD_ALIAS.$position => Ocl::customField($name)])
            ->all();
    }
}

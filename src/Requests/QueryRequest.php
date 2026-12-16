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

/** @template TFilter of Filter */
abstract class QueryRequest extends Request implements HasBody
{
    use HasXmlBody;

    public const string CUSTOM_FIELD_ALIAS = 'customField';

    protected Method $method = Method::POST;

    /** @param  TFilter  $filter */
    public function __construct(protected readonly Filter $filter) {}

    public function resolveEndpoint(): string
    {
        return '/xml';
    }

    /** @return class-string<Translation> */
    abstract protected function translation(): string;

    /**
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function key(string $key): string
    {
        return $this->translation()::key($key, Translation::language());
    }

    /**
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function class(string $key): string
    {
        return $this->translation()::class($key, Translation::language());
    }

    /**
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function objects(string $key): string
    {
        return $this->translation()::objects($key, Translation::language());
    }

    /**
     * @throws InvalidLanguageException
     * @throws UnknownKeyWordException
     */
    protected function path(string $path): string
    {
        return $this->translation()::path($path, Translation::language());
    }

    abstract protected function ocl(): string;

    /** @return array<int, string> */
    abstract protected function members(): array;

    /** @return array<string, string> */
    public function memberNames(): array
    {
        return $this->translation()::names($this->members());
    }

    public function limit(): ?int
    {
        return $this->filter->limit;
    }

    public function offset(): int
    {
        return $this->filter->offset;
    }

    /** @return array<string, string> */
    protected function expressions(): array
    {
        return [];
    }

    /** @return array<int, string> */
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

    /** @return array<string, string> */
    private function customFieldExpressions(): array
    {
        return collect($this->customFields())
            ->mapWithKeys(fn (string $name, int $position): array => [self::CUSTOM_FIELD_ALIAS.$position => Ocl::customField($name)])
            ->all();
    }
}

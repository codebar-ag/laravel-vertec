<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests;

use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Support\Xml;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasXmlBody;

abstract class QueryRequest extends Request implements HasBody
{
    use HasXmlBody;

    /** The custom field at position 0 is returned as "customField0", and so on. */
    public const string CUSTOM_FIELD_ALIAS = 'customField';

    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return '/xml';
    }

    abstract protected function ocl(): string;

    /** @return array<int, string> */
    abstract protected function members(): array;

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
    abstract public function customFields(): array;

    protected function defaultBody(): string
    {
        return Xml::envelope(
            '<Query>'
            .'<Selection>'.Xml::element('ocl', $this->ocl()).'</Selection>'
            .'<Resultdef>'.$this->memberElements().$this->expressionElements().'</Resultdef>'
            .'</Query>'
        );
    }

    private function memberElements(): string
    {
        return collect($this->members())
            ->map(fn (string $member): string => Xml::element('member', $member))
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

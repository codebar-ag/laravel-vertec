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

    /** The objects that are asked for, before they are cut to a page. */
    abstract protected function ocl(): string;

    /**
     * The members that are read for every object: the English name of each member, with its German name.
     *
     * A member is asked for by its English name. A Vertec instance that still names its model in German
     * understands that name, but returns the value under the German name, see germanNames().
     *
     * @return array<string, string>
     */
    abstract protected function members(): array;

    /**
     * The German names of the members that are asked for, in lower case, with the English name each stands for.
     *
     * @return array<string, string>
     */
    public function germanNames(): array
    {
        return collect($this->members())
            ->mapWithKeys(fn (string $german, string $english): array => [strtolower($german) => $english])
            ->all();
    }

    /** The number of objects that are asked for at most. Null: all of them. */
    public function limit(): ?int
    {
        return null;
    }

    /** The number of objects that are skipped before the first one that is asked for. */
    public function offset(): int
    {
        return 0;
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
    abstract public function customFields(): array;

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
        return collect(array_keys($this->members()))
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

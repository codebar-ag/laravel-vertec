<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests;

use CodebarAg\Vertec\Support\Xml;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasXmlBody;

abstract class QueryRequest extends Request implements HasBody
{
    use HasXmlBody;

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
            ->map(fn (string $ocl, string $alias): string => '<expression>'.Xml::element('alias', $alias).Xml::element('ocl', $ocl).'</expression>')
            ->implode('');
    }
}

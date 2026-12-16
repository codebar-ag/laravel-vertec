<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests;

use CodebarAg\Vertec\Contracts\Filter;
use CodebarAg\Vertec\Exceptions\InvalidLanguageException;
use CodebarAg\Vertec\Exceptions\UnknownKeyWordException;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Support\Xml;
use CodebarAg\Vertec\Translations\Translation;
use Illuminate\Support\Facades\Cache;
use Saloon\CachePlugin\Contracts\Cacheable;
use Saloon\CachePlugin\Contracts\Driver;
use Saloon\CachePlugin\Drivers\LaravelCacheDriver;
use Saloon\CachePlugin\Helpers\CacheKeyHelper;
use Saloon\CachePlugin\Traits\HasCaching;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasXmlBody;

/** @template TFilter of Filter */
abstract class QueryRequest extends Request implements Cacheable, HasBody
{
    use HasCaching {
        bootHasCaching as private bootCacheWithALifetime;
    }
    use HasXmlBody;

    public const string CUSTOM_FIELD_ALIAS = 'customField';

    private const int DEFAULT_CACHE_LIFETIME_IN_SECONDS = 60;

    protected Method $method = Method::POST;

    /** @param  TFilter  $filter */
    public function __construct(protected readonly Filter $filter) {}

    public function resolveEndpoint(): string
    {
        return '/xml';
    }

    public function bootHasCaching(PendingRequest $pendingRequest): void
    {
        if ($this->cacheExpiryInSeconds() === 0) {
            return;
        }

        $this->bootCacheWithALifetime($pendingRequest);
    }

    public function resolveCacheDriver(): Driver
    {
        $store = config('vertec.cache_store');

        return new LaravelCacheDriver(Cache::store(is_string($store) && $store !== '' ? $store : null));
    }

    public function cacheExpiryInSeconds(): int
    {
        $lifetime = config('vertec.cache_lifetime');

        return is_numeric($lifetime) && (int) $lifetime >= 0 ? (int) $lifetime : self::DEFAULT_CACHE_LIFETIME_IN_SECONDS;
    }

    public function hasRequestFailed(Response $response): ?bool
    {
        return Xml::isAnswer(Xml::message($response->body())) ? null : true;
    }

    protected function cacheKey(PendingRequest $pendingRequest): string
    {
        return CacheKeyHelper::create($pendingRequest).$this->body()->all();
    }

    /** @return array<int, Method> */
    protected function getCacheableMethods(): array
    {
        return [Method::POST];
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

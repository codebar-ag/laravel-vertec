<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses;

use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Value;
use Saloon\Http\Response;
use SimpleXMLElement;

/**
 * @template TDto of object
 */
abstract readonly class VertecResponse
{
    private ?SimpleXMLElement $message;

    /** @var array<int, TDto>|null */
    private ?array $dto;

    final protected function __construct(private Response $response)
    {
        $this->message = $this->parse($response->body());
        $this->dto = $this->successful() ? array_map($this->toDto(...), $this->objects()) : null;
    }

    /**
     * @param  array<string, mixed>  $object
     * @return TDto
     */
    abstract protected function toDto(array $object): object;

    /** @return array<int, TDto>|null */
    public function dto(): ?array
    {
        return $this->dto;
    }

    public function successful(): bool
    {
        return $this->response->successful()
            && $this->message !== null
            && $this->message->getName() !== 'Fault';
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    public function status(): int
    {
        return $this->response->status();
    }

    public function error(): ?string
    {
        if ($this->successful()) {
            return null;
        }

        if ($this->message === null) {
            return $this->response->body();
        }

        return collect($this->message->xpath('.//text()') ?: [])
            ->map(fn (SimpleXMLElement $node): string => trim((string) $node))
            ->reject(fn (string $text): bool => $text === '')
            ->implode(' ');
    }

    /** @return array<int, array<string, mixed>> */
    private function objects(): array
    {
        if ($this->message === null) {
            return [];
        }

        $objects = [];

        foreach ($this->message->children() as $object) {
            $values = $this->values($object);

            if (is_array($values)) {
                $objects[] = $this->withCustomFields($this->withEnglishNames($values));
            }
        }

        return $objects;
    }

    /**
     * Puts every member under its English name.
     *
     * A Vertec instance that still names its model in German returns a member under its German name,
     * whichever name it was asked for by. Upper and lower case of a name are not told apart, as in Vertec.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withEnglishNames(array $values): array
    {
        $request = $this->response->getRequest();
        $germanNames = $request instanceof QueryRequest ? $request->germanNames() : [];
        $named = [];

        foreach ($values as $name => $value) {
            $named[$germanNames[strtolower($name)] ?? $name] = $value;
        }

        return $named;
    }

    /**
     * Collects the custom fields the request asked for under their names.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withCustomFields(array $values): array
    {
        $request = $this->response->getRequest();
        $customFields = [];

        foreach ($request instanceof QueryRequest ? $request->customFields() : [] as $position => $name) {
            $alias = QueryRequest::CUSTOM_FIELD_ALIAS.$position;
            $customFields[$name] = $values[$alias] ?? null;
            unset($values[$alias]);
        }

        return [...$values, Value::CUSTOM_FIELDS => $customFields];
    }

    /** @return array<string, mixed>|string */
    private function values(SimpleXMLElement $element): array|string
    {
        if ($element->count() === 0) {
            return (string) $element;
        }

        $values = [];

        foreach ($element->children() as $child) {
            $values[$child->getName()] = $this->values($child);
        }

        return $values;
    }

    private function parse(string $body): ?SimpleXMLElement
    {
        if (trim($body) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $envelope = simplexml_load_string($body);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($envelope === false) {
            return null;
        }

        $messages = $envelope->xpath('/*/*[local-name()="Body"]/*') ?: [];

        return $messages[0] ?? null;
    }
}

<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses;

use Saloon\Http\Response;
use SimpleXMLElement;

abstract class VertecResponse
{
    private ?SimpleXMLElement $message;

    protected function __construct(protected readonly Response $response)
    {
        $this->message = $this->parse($response->body());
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

        $text = [];

        foreach ($this->message->xpath('.//text()') ?: [] as $node) {
            $text[] = trim((string) $node);
        }

        return implode(' ', array_filter($text, fn (string $part) => $part !== ''));
    }

    /** @return array<int, array<string, mixed>> */
    protected function objects(): array
    {
        if (! $this->successful() || $this->message === null) {
            return [];
        }

        $objects = [];

        foreach ($this->message->children() as $object) {
            $values = $this->values($object);

            if (is_array($values)) {
                $objects[] = $values;
            }
        }

        return $objects;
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

        foreach ($envelope->xpath('/*/*[local-name()="Body"]/*') ?: [] as $message) {
            return $message;
        }

        return null;
    }
}

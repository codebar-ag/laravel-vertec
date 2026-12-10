<?php

namespace CodebarAg\Vertec\Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Saloon\Data\RecordedResponse;
use Saloon\Http\Faking\Fixture;

/**
 * A fixture that is safe to commit when it is recorded from a real Vertec instance:
 * it keeps only the first objects of the answer, replaces every text that names a
 * person or a project by a placeholder and drops all headers but the content type.
 */
class VertecFixture extends Fixture
{
    /** The number of objects that are kept from a recorded answer. */
    private const int MAX_OBJECTS = 3;

    /**
     * Members whose text is replaced, with the placeholder that takes its place.
     * "%d" is the position of the object in the answer, starting at 1.
     *
     * @var array<string, string>
     */
    private const array PLACEHOLDERS = [
        'name' => 'User %d',
        'kuerzel' => 'E%d',
        'code' => 'PROJECT-%d',
        'betreffend' => 'Project %d',
        'beschrieb' => 'Description %d',
        'projektnummer' => 'NUMBER-%d',
        'dokPfad' => 'P:\\Projects\\%d',
        'managerAbbreviation' => 'E%d',
        'userAbbreviation' => 'E%d',
    ];

    protected function beforeSave(RecordedResponse $recordedResponse): RecordedResponse
    {
        $recordedResponse->headers = ['Content-Type' => 'text/xml'];

        if (is_string($recordedResponse->data)) {
            $recordedResponse->data = $this->anonymise($recordedResponse->data);
        }

        return $recordedResponse;
    }

    private function anonymise(string $body): string
    {
        $document = $this->load($body);

        if ($document === null) {
            return $body;
        }

        foreach ($this->objects($document) as $index => $object) {
            $position = $index + 1;

            if ($position > self::MAX_OBJECTS) {
                $object->remove();

                continue;
            }

            $this->replaceTexts($object, $position);
        }

        $document->formatOutput = true;
        $xml = $document->saveXML($document->documentElement);

        return $xml === false ? $body : $xml;
    }

    private function load(string $body): ?DOMDocument
    {
        if (trim($body) === '') {
            return null;
        }

        $document = new DOMDocument;
        $document->preserveWhiteSpace = false;

        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($body);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $document : null;
    }

    /** @return array<int, DOMElement> */
    private function objects(DOMDocument $document): array
    {
        $objects = (new DOMXPath($document))->query('/*/*[local-name()="Body"]/*[local-name()="QueryResponse"]/*') ?: [];

        return array_values(array_filter(
            iterator_to_array($objects, false),
            fn (mixed $object): bool => $object instanceof DOMElement,
        ));
    }

    private function replaceTexts(DOMElement $object, int $position): void
    {
        foreach ($object->childNodes as $member) {
            $placeholder = self::PLACEHOLDERS[$member->localName ?? ''] ?? null;

            if ($placeholder === null || $member->textContent === '') {
                continue;
            }

            $member->textContent = sprintf($placeholder, $position);
        }
    }
}

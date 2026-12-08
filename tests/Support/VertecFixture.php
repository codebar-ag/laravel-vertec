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
        'name' => 'Employee %d',
        'kuerzel' => 'E%d',
        'code' => 'PROJECT-%d',
        'betreffend' => 'Project %d',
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
        $document = new DOMDocument;
        $document->preserveWhiteSpace = false;

        $previous = libxml_use_internal_errors(true);
        $loaded = trim($body) !== '' && $document->loadXML($body);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return $body;
        }

        $position = 0;

        foreach ((new DOMXPath($document))->query('/*/*[local-name()="Body"]/*[local-name()="QueryResponse"]/*') ?: [] as $object) {
            if (! $object instanceof DOMElement) {
                continue;
            }

            $position++;

            if ($position > self::MAX_OBJECTS) {
                $object->parentNode?->removeChild($object);

                continue;
            }

            foreach ($object->childNodes as $member) {
                if ($member instanceof DOMElement && isset(self::PLACEHOLDERS[$member->localName]) && $member->textContent !== '') {
                    $member->textContent = sprintf(self::PLACEHOLDERS[$member->localName], $position);
                }
            }
        }

        $document->formatOutput = true;
        $xml = $document->saveXML($document->documentElement);

        return $xml === false ? $body : $xml;
    }
}

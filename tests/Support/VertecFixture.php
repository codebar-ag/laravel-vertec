<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Tests\Support;

use CodebarAg\Vertec\Requests\QueryRequest;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Saloon\Data\RecordedResponse;
use Saloon\Http\Faking\Fixture;

/**
 * A fixture that is safe to commit when it is recorded from a real Vertec instance:
 * it keeps only the first objects of the answer, replaces every text, every day and
 * point in time, every number of minutes and the value of every custom field by a
 * placeholder, numbers the object ids anew, and drops all headers but the content type.
 * Only the flags of an object and which of its members are empty stay as Vertec returned them.
 * A member the fixture does not know is replaced as well, so nothing is kept by oversight.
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
        'abbreviation' => 'E%d',
        'code' => 'PROJECT-%d',
        'regarding' => 'Project %d',
        'description' => 'Description %d',
        'projectnumber' => 'NUMBER-%d',
        'docPath' => 'P:\\Projects\\%d',
        'managerAbbreviation' => 'E%d',
        'userAbbreviation' => 'E%d',
        'typeName' => 'Type %d',
        'typeCode' => 'TYPE%d',
        'entryDate' => '2026-01-0%d',
        'endDate' => '2026-01-1%d',
        'modifiedDateTime' => '2026-01-01T12:00:0%d',
        'creationDateTime' => '2026-01-01T08:00:0%d',
        'remarks' => 'Remarks %d',
        'kindName' => 'Kind %d',
        'minutesAbsent' => '240',
    ];

    /**
     * The German names of the members above, in lower case: an instance that names its model in German returns those.
     *
     * @var array<string, string>
     */
    private const array GERMAN_NAMES = [
        'kuerzel' => 'abbreviation',
        'betreffend' => 'regarding',
        'beschrieb' => 'description',
        'projektnummer' => 'projectnumber',
        'dokpfad' => 'docPath',
        'datum' => 'entryDate',
        'bisdatum' => 'endDate',
        'minutenabwesend' => 'minutesAbsent',
        'bemerkung' => 'remarks',
        'art' => 'kind',
    ];

    /**
     * Classes whose code is no project code, in lower case, with the placeholder of their code.
     *
     * @var array<string, string>
     */
    private const array CODE_PLACEHOLDERS = [
        'absencetype' => 'TYPE%d',
        'abwesenheitstyp' => 'TYPE%d',
    ];

    /**
     * Members that are kept as they are: flags, the object id, which is numbered anew, and the kind and
     * priority of an absence type, which are small numbers of Vertec itself and no data of the instance.
     */
    private const array KEPT = ['objid', 'active', 'aktiv', 'userIsUser', 'kind', 'art', 'priority'];

    /** The placeholder of a member the fixture does not know. */
    private const string UNKNOWN_PLACEHOLDER = 'Value %d';

    /** The first object id of a fixture: every id of the answer is replaced by the next free number from here on. */
    private const int FIRST_ID = 101;

    /** A custom field can hold anything, so its value is always replaced. */
    private const string CUSTOM_FIELD_PLACEHOLDER = 'Custom field value %d';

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

        $this->renumberIds($document);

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

    /** The same object keeps the same new id wherever it is referred to, so the references in a fixture still match. */
    private function renumberIds(DOMDocument $document): void
    {
        $ids = [];

        foreach ((new DOMXPath($document))->query('//*[local-name()="objid" or local-name()="objref"]') ?: [] as $id) {
            if ($id->textContent === '') {
                continue;
            }

            $ids[$id->textContent] ??= (string) (self::FIRST_ID + count($ids));
            $id->textContent = $ids[$id->textContent];
        }
    }

    private function replaceTexts(DOMElement $object, int $position): void
    {
        foreach ($object->childNodes as $member) {
            if (! $member instanceof DOMElement || in_array($member->localName, self::KEPT, true) || $member->childElementCount > 0) {
                continue;
            }

            $name = self::GERMAN_NAMES[strtolower($member->localName ?? '')] ?? $member->localName ?? '';
            $placeholder = self::PLACEHOLDERS[$name] ?? self::UNKNOWN_PLACEHOLDER;

            if ($name === 'code') {
                $placeholder = self::CODE_PLACEHOLDERS[strtolower($object->localName ?? '')] ?? $placeholder;
            }

            if (preg_match('/^'.QueryRequest::CUSTOM_FIELD_ALIAS.'\\d+$/', $name) === 1) {
                $placeholder = self::CUSTOM_FIELD_PLACEHOLDER;
            }

            if ($member->textContent === '') {
                continue;
            }

            $member->textContent = sprintf($placeholder, $position);
        }
    }
}

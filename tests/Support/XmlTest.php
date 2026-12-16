<?php

declare(strict_types=1);

use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use CodebarAg\Vertec\Support\Xml;

it('wraps a body in an envelope', function () {
    // Act & Assert
    expect(Xml::envelope('<Query/>'))->toBe('<Envelope><Body><Query/></Body></Envelope>');
});

it('puts a text in an element', function () {
    // Act & Assert
    expect(Xml::element('member', 'code'))->toBe('<member>code</member>');
});

it('escapes what would change the XML', function (string $text, string $escaped) {
    // Act & Assert
    expect(Xml::element('ocl', $text))->toBe('<ocl>'.$escaped.'</ocl>');
})->with([
    'tag' => ['</ocl><ocl>project', '&lt;/ocl&gt;&lt;ocl&gt;project'],
    'ampersand' => ['a & b', 'a &amp; b'],
    'single quote' => ["code = 'A'", 'code = &apos;A&apos;'],
    'double quote' => ['"A"', '&quot;A&quot;'],
    'arrow' => ['project->select(active)', 'project-&gt;select(active)'],
    'umlaut' => ['Zürich', 'Zürich'],
    'empty' => ['', ''],
]);

it('builds XML that can be read again', function () {
    // Act
    $xml = simplexml_load_string(Xml::envelope(Xml::element('ocl', "a < b & c > 'd'")));

    // Assert
    expect($xml)->not->toBeFalse()
        ->and((string) $xml->Body->ocl)->toBe("a < b & c > 'd'");
});

it('rejects a text that is not valid UTF-8', function () {
    // Act & Assert
    Xml::element('ocl', "code = 'A\xff'");
})->throws(InvalidFilterException::class, 'A text that is sent to Vertec must be valid UTF-8.');

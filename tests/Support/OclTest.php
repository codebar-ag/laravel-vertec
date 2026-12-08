<?php

use CodebarAg\Vertec\Support\Ocl;

it('selects all objects of a class without conditions', function () {
    expect(Ocl::select('projekt', []))->toBe('projekt');
});

it('combines the conditions with and', function () {
    expect(Ocl::select('projekt', ['aktiv', "code = 'A'"]))->toBe("projekt->select((aktiv) and (code = 'A'))");
});

it('encodes a date', function () {
    expect(Ocl::date(new DateTimeImmutable('2026-12-01')))->toBe('encodeDate(2026,12,1)');
});

it('accepts an object id of digits only', function () {
    expect(Ocl::id(1958))->toBe('1958')
        ->and(Ocl::id('1958'))->toBe('1958');
});

it('rejects an object id that is not a number', function (string $id) {
    Ocl::id($id);
})->with(['', '1958 or true', '-1', '1.5'])->throws(InvalidArgumentException::class);

it('quotes a text', function () {
    expect(Ocl::string('RND-001'))->toBe("'RND-001'");
});

it('rejects a text that could leave its quotes', function (string $text) {
    Ocl::string($text);
})->with(["A' or true or code = 'B", "line\nbreak"])->throws(InvalidArgumentException::class);

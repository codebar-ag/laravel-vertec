<?php

use CodebarAg\Vertec\Support\PathSegment;

it('leaves regular ids untouched', function (string $id) {
    expect(PathSegment::encode($id))->toBe($id);
})->with([
    '12345',
    'abc-DEF_123',
]);

it('escapes characters that would leave the path segment', function (string $id, string $expected) {
    expect(PathSegment::encode($id))->toBe($expected);
})->with([
    ['abc/def', 'abc%2Fdef'],
    ['abc\\def', 'abc%5Cdef'],
    ['abc?limit=1', 'abc%3Flimit=1'],
    ['abc#fragment', 'abc%23fragment'],
    ['.', '%2E'],
    ['..', '%2E%2E'],
    ['a.b', 'a.b'],
]);

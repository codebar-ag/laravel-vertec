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
    expect(Ocl::id('1958'))->toBe('1958');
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

it('leaves out the conditions of filters that are not set', function () {
    expect(Ocl::select('projekt', [null, 'aktiv', null]))->toBe('projekt->select((aktiv))')
        ->and(Ocl::select('projekt', [null]))->toBe('projekt');
});

it('builds a condition for a filter that is set', function () {
    expect(Ocl::whereId('bearbeiter.objid', '1958'))->toBe('bearbeiter.objid = 1958')
        ->and(Ocl::whereString('code', 'RND-001'))->toBe("code = 'RND-001'")
        ->and(Ocl::whereOnOrBefore('datum', new DateTimeImmutable('2026-12-31')))->toBe('datum <= encodeDate(2026,12,31)')
        ->and(Ocl::whereFlag('aktiv', true))->toBe('aktiv')
        ->and(Ocl::whereFlag('aktiv', false))->toBe('not aktiv');
});

it('builds no condition for a filter that is not set', function () {
    expect(Ocl::whereId('bearbeiter.objid', null))->toBeNull()
        ->and(Ocl::whereString('code', null))->toBeNull()
        ->and(Ocl::whereOnOrBefore('datum', null))->toBeNull()
        ->and(Ocl::whereFlag('aktiv', null))->toBeNull();
});

it('combines conditions with and or with or, each in its own brackets', function () {
    expect(Ocl::allOf('aktiv', null, "code = 'A'"))->toBe("(aktiv) and (code = 'A')")
        ->and(Ocl::anyOf('aktiv', Ocl::allOf('a', 'b')))->toBe('(aktiv) or ((a) and (b))')
        ->and(Ocl::allOf(null))->toBeNull()
        ->and(Ocl::anyOf())->toBeNull();
});

it('builds the conditions for a day and for a member without a value', function () {
    expect(Ocl::whereOnOrAfter('datum', new DateTimeImmutable('2026-12-01')))->toBe('datum >= encodeDate(2026,12,1)')
        ->and(Ocl::whereOnOrAfter('datum', null))->toBeNull()
        ->and(Ocl::whereEmpty('bisDatum'))->toBe("bisDatum.asString = ''");
});

it('writes a point in time as the day number of Vertec', function (string $dateTime, string $expected) {
    expect(Ocl::dateTime(new DateTimeImmutable($dateTime)))->toBe($expected);
})->with([
    ['1899-12-30 00:00:00', '0.000000'],
    ['2026-12-10 00:00:00', '46366.000000'],
    ['2026-12-10 18:00:00', '46366.750000'],
    ['2026-12-10 18:00:00 +09:00', '46366.750000'],
]);

it('reads a custom field as a text', function () {
    expect(Ocl::customField('Proj_Gemeinde'))->toBe("zusatzfeldAsString('Proj_Gemeinde')");
});

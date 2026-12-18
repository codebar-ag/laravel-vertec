<?php

declare(strict_types=1);

use CodebarAg\Vertec\Exceptions\InvalidFilterException;
use CodebarAg\Vertec\Support\Ocl;

it('selects all objects of a class without conditions', function () {
    // Act & Assert
    expect(Ocl::select('project', []))->toBe('project');
});

it('combines the conditions with and', function () {
    // Act & Assert
    expect(Ocl::select('project', ['active', "code = 'A'"]))->toBe("project->select((active) and (code = 'A'))");
});

it('encodes a date', function () {
    // Act & Assert
    expect(Ocl::date(new DateTimeImmutable('2026-12-01')))->toBe('encodeDate(2026,12,1)');
});

it('accepts an object id of digits only', function () {
    // Act & Assert
    expect(Ocl::id('1001'))->toBe('1001');
});

it('rejects an object id that is not a number', function (string $id) {
    // Act & Assert
    Ocl::id($id);
})->with(['', '1001 or true', '-1', '1.5'])->throws(InvalidArgumentException::class);

it('quotes a text', function () {
    // Act & Assert
    expect(Ocl::string('RND-001'))->toBe("'RND-001'");
});

it('rejects a text that could leave its quotes', function (string $text) {
    // Act & Assert
    Ocl::string($text);
})->with(["A' or true or code = 'B", "line\nbreak"])->throws(InvalidArgumentException::class);

it('leaves out the conditions of filters that are not set', function () {
    // Act & Assert
    expect(Ocl::select('project', [null, 'active', null]))->toBe('project->select((active))')
        ->and(Ocl::select('project', [null]))->toBe('project');
});

it('builds a condition for a filter that is set', function () {
    // Act & Assert
    expect(Ocl::whereId('user.objid', '1001'))->toBe('user.objid = 1001')
        ->and(Ocl::whereString('code', 'RND-001'))->toBe("code = 'RND-001'")
        ->and(Ocl::whereContains('type.designation', 'Prod'))->toBe("type.designation->sqlLike('%Prod%')")
        ->and(Ocl::whereOnOrBefore('entryDate', new DateTimeImmutable('2026-12-31')))->toBe('entryDate <= encodeDate(2026,12,31)')
        ->and(Ocl::whereFlag('active', true))->toBe('active')
        ->and(Ocl::whereFlag('active', false))->toBe('not active');
});

it('builds no condition for a filter that is not set', function () {
    // Act & Assert
    expect(Ocl::whereId('user.objid', null))->toBeNull()
        ->and(Ocl::whereString('code', null))->toBeNull()
        ->and(Ocl::whereContains('type.designation', null))->toBeNull()
        ->and(Ocl::whereOnOrBefore('entryDate', null))->toBeNull()
        ->and(Ocl::whereFlag('active', null))->toBeNull();
});

it('combines conditions with and or with or, each in its own brackets', function () {
    // Act & Assert
    expect(Ocl::allOf('active', null, "code = 'A'"))->toBe("(active) and (code = 'A')")
        ->and(Ocl::anyOf('active', Ocl::allOf('a', 'b')))->toBe('(active) or ((a) and (b))')
        ->and(Ocl::allOf(null))->toBeNull()
        ->and(Ocl::anyOf())->toBeNull();
});

it('builds the conditions for a day and for a member without a value', function () {
    // Act & Assert
    expect(Ocl::whereOnOrAfter('entryDate', new DateTimeImmutable('2026-12-01')))->toBe('entryDate >= encodeDate(2026,12,1)')
        ->and(Ocl::whereOnOrAfter('entryDate', null))->toBeNull()
        ->and(Ocl::whereEmpty('endDate'))->toBe("endDate.asString = ''");
});

it('writes a point in time as the day number of Vertec', function (string $dateTime, string $expected) {
    // Act & Assert
    expect(Ocl::dateTime(new DateTimeImmutable($dateTime)))->toBe($expected);
})->with([
    ['1899-12-30 00:00:00', '0.000000'],
    ['2026-12-10 00:00:00', '46366.000000'],
    ['2026-12-10 18:00:00', '46366.750000'],
]);

it('rounds the time of day down, so that the number never lies after its second', function () {
    // Act & Assert
    // 15:42:16 is 0.65435185… of a day; rounded up to 0.654352 a change in that very second would be missed.
    expect(Ocl::dateTime(new DateTimeImmutable('2026-12-08 15:42:16')))->toBe('46364.654351');
});

it('converts a point in time to the time zone of the Vertec instance', function () {
    // Arrange
    config()->set('vertec.timezone', 'Europe/Zurich');

    // Act & Assert
    expect(Ocl::dateTime(new DateTimeImmutable('2026-12-10 17:00:00 UTC')))->toBe('46366.750000')
        ->and(Ocl::dateTime(new DateTimeImmutable('2026-12-10 18:00:00 Europe/Zurich')))->toBe('46366.750000');
});

it('converts a point in time to the time zone of the application when none is configured', function () {
    // Act & Assert
    expect(Ocl::dateTime(new DateTimeImmutable('2026-12-10 18:00:00 +09:00')))->toBe('46366.375000');
});

it('rejects an empty filter text', function () {
    // Act & Assert
    Ocl::whereString('code', '');
})->throws(InvalidArgumentException::class);

it('rejects an empty text to search for', function () {
    // Act & Assert
    Ocl::whereContains('type.designation', '');
})->throws(InvalidArgumentException::class);

it('reads a custom field as a text', function () {
    // Act & Assert
    expect(Ocl::customField('Proj_Category'))->toBe("customFieldAsString('Proj_Category')");
});

it('cuts the objects to a page in the order of their object id', function () {
    // Act & Assert
    expect(Ocl::page('project', null))->toBe('project')
        ->and(Ocl::page('project', 100))->toBe('project->orderby(objid)->subSequence(1, 100)')
        ->and(Ocl::page('project->select((active))', 100, 200))->toBe('project->select((active))->orderby(objid)->subSequence(201, 300)');
});

it('rejects a page that cannot be asked for', function (?int $limit, int $offset) {
    // Act & Assert
    Ocl::page('project', $limit, $offset);
})->with([
    'a limit of zero' => [0, 0],
    'a limit below zero' => [-1, 0],
    'an offset below zero' => [10, -1],
    'an offset without a limit' => [null, 10],
])->throws(InvalidArgumentException::class);

it('builds the conditions for the class of an object and for one of several objects', function () {
    // Act & Assert
    expect(Ocl::whereKindOf('user', 'User', true))->toBe('user.oclIsKindOf(User)')
        ->and(Ocl::whereKindOf('user', 'User', false))->toBe('not user.oclIsKindOf(User)')
        ->and(Ocl::whereKindOf('user', 'User', null))->toBeNull()
        ->and(Ocl::whereIdIn('typelink.objid', ['1002', '1003']))->toBe('(typelink.objid = 1002) or (typelink.objid = 1003)')
        ->and(Ocl::whereIdIn('typelink.objid', []))->toBeNull();
});

it('rejects an object id that is not a number among several', function () {
    // Act & Assert
    Ocl::whereIdIn('typelink.objid', ['1002', '1 or true']);
})->throws(InvalidArgumentException::class);

it('builds the conditions for custom fields in one way for every type of field', function () {
    // Act & Assert
    expect(Ocl::whereCustomFields([]))->toBeNull()
        ->and(Ocl::whereCustomFields(['Proj_Category' => 'Text']))->toBe("(customFieldAsString('Proj_Category') = 'Text')")
        ->and(Ocl::whereCustomFields(['Type_Approved' => true, 'Type_Hidden' => false, 'Type_Note' => null]))
        ->toBe("(customFieldAsString('Type_Approved') = 'Y') and (customFieldAsString('Type_Hidden') = 'N') and (customFieldAsString('Type_Note') = '')");
});

it('rejects a custom field filter that cannot be asked for', function (array $values) {
    // Act & Assert
    Ocl::whereCustomFields($values);
})->with([
    'no name' => [['Text']],
    'an empty name' => [['' => 'Text']],
    'an empty text' => [['Proj_Category' => '']],
    'a quote in the name' => [["x') or ('" => 'Text']],
    'a quote in the text' => [['Proj_Category' => "x' or 'a' = 'a"]],
])->throws(InvalidArgumentException::class);

it('builds the conditions for one of several texts and for a whole number', function () {
    // Act & Assert
    expect(Ocl::whereStringIn('code', ['VAC', 'ILL', 'VAC']))->toBe("(code = 'VAC') or (code = 'ILL')")
        ->and(Ocl::whereStringIn('code', []))->toBeNull()
        ->and(Ocl::whereInt('kind', 0))->toBe('kind = 0')
        ->and(Ocl::whereInt('kind', -1))->toBe('kind = -1')
        ->and(Ocl::whereInt('kind', null))->toBeNull();
});

it('rejects a text that cannot be asked for among several', function (array $values) {
    // Act & Assert
    Ocl::whereStringIn('code', $values);
})->with([
    'an empty text' => [['VAC', '']],
    'a quote in the text' => [['VAC', "x' or 'a' = 'a"]],
])->throws(InvalidArgumentException::class);

it('names the members of a group as the objects to select from', function () {
    // Act & Assert
    expect(Ocl::membersOf('usergroup', 'users', '1004'))->toBe('usergroup->select(objid = 1004).users')
        ->and(Ocl::select(Ocl::membersOf('usergroup', 'users', '1004'), [Ocl::isKindOf('User')]))->toBe('usergroup->select(objid = 1004).users->select((oclIsKindOf(User)))');
});

it('builds the condition for a member that is a group or belongs to it', function () {
    // Act & Assert
    expect(Ocl::whereMemberOf('user', 'UserGroup', 'users', '1004'))->toBe('(user.objid = 1004) or (UserGroup.allInstances->select(objid = 1004).users->includes(user))')
        ->and(Ocl::whereMemberOf('user', 'UserGroup', 'users', null))->toBeNull();
});

it('rejects the id of a group that is not a number as the objects to select from', function (string $id) {
    // Act & Assert
    Ocl::membersOf('usergroup', 'users', $id);
})->with(['', '1004 or true', '1004).users->union(user'])->throws(InvalidFilterException::class);

it('rejects the id of a group that is not a number as a condition', function (string $id) {
    // Act & Assert
    Ocl::whereMemberOf('user', 'UserGroup', 'users', $id);
})->with(['', '1004 or true', '1004) or (true'])->throws(InvalidFilterException::class);

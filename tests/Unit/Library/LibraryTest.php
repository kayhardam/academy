<?php

use App\Library\InvalidLibrary;
use App\Library\Library;

/** The errors Library::fromArray() finds in $data; none when it reads it. */
function libraryErrors(mixed $data): array
{
    try {
        Library::fromArray($data);

        return [];
    } catch (InvalidLibrary $e) {
        return $e->errors;
    }
}

/** The fixture with one field of item or series $index set; null removes the field. */
function withField(string $list, int $index, string $field, mixed $value): array
{
    $library = libraryFixture();
    if ($value === null) {
        unset($library[$list][$index][$field]);
    } else {
        $library[$list][$index][$field] = $value;
    }

    return $library;
}

test('the fixture is a library, with the fields the import uses', function () {
    $fixture = libraryFixture();
    $fixture['items'][0]['unused'] = 'a field the export may add later';

    $library = Library::fromArray($fixture);

    expect($library->items)->toHaveCount(4)
        ->and($library->series)->toHaveCount(2)
        ->and(array_keys($library->items[0]))
        ->toEqualCanonicalizing(['lang', 'slug', 'type', 'title', 'category', 'ages', 'level', 'summary', 'details', 'board', 'link', 'path'])
        ->and($library->series[0])->toBe(libraryFixture()['series'][0]);
});

test('a library with no series is a library', function () {
    // There are no series files yet, and the import must work then too.
    $library = Library::fromArray([...libraryFixture(), 'series' => []]);

    expect($library->items)->toHaveCount(4)
        ->and($library->series)->toBe([]);
});

test('an error is one line that says where it is', function (mixed $data, array $errors) {
    expect(libraryErrors($data))->toBe($errors);
})->with([
    'not an object' => [['items', 'series'], ['The file holds no object with items and series.']],
    'a string' => ['library', ['The file holds no object with items and series.']],
    'no items' => [['series' => []], ['items: is not a list.']],
    'no exercises' => [['items' => [], 'series' => []], ['items: there are no exercises.']],
    'no series' => [['items' => libraryFixture()['items']], ['series: is not a list.']],
    'an item that is not an object' => [
        ['items' => ['cross-in-pairs'], 'series' => []],
        ['items.0: is not an object.'],
    ],
    'a missing field' => [
        withField('items', 1, 'title', null),
        ['items.1 "pass-and-go": title is missing.'],
    ],
    'a slug without text' => [
        withField('items', 0, 'slug', ''),
        ['items.0: slug is not a string with text.'],
    ],
    'ages that are no list' => [
        withField('items', 0, 'ages', 'u12'),
        ['items.0 "cross-in-pairs": ages is not a list of strings.'],
    ],
    'ages with a number' => [
        withField('items', 0, 'ages', ['u12', 14]),
        ['items.0 "cross-in-pairs": ages is not a list of strings.'],
    ],
    'a board that is no object' => [
        withField('items', 0, 'board', '2.XY9d'),
        ['items.0 "cross-in-pairs": board is not an object.'],
    ],
    'details that are a list' => [
        withField('items', 0, 'details', ['Kruisen met de bal op tempo.']),
        ['items.0 "cross-in-pairs": details is not an object.'],
    ],
    'a position that is a string' => [
        withField('series', 0, 'position', '1'),
        ['series.0 "passing": position is not a whole number.'],
    ],
    'a position with a fraction' => [
        withField('series', 0, 'position', 1.5),
        ['series.0 "passing": position is not a whole number.'],
    ],
]);

test('an item or a series is in the file once per language', function () {
    $twice = libraryFixture();
    $twice['items'][] = $twice['items'][0];
    $twice['series'][] = $twice['series'][1];

    expect(libraryErrors($twice))->toBe([
        'items.4 "cross-in-pairs": nl/cross-in-pairs is also items.0.',
        'series.2 "crossing": nl/crossing is also series.1.',
    ]);

    $otherLanguage = libraryFixture();
    $otherLanguage['items'][] = [...$otherLanguage['items'][0], 'lang' => 'en'];
    $otherLanguage['series'][] = [...$otherLanguage['series'][1], 'lang' => 'en', 'items' => ['cross-in-pairs']];

    expect(libraryErrors($otherLanguage))->toBe([]);
});

test('a series names exercises of the file in its language, each once', function () {
    $library = libraryFixture();
    $library['series'][0]['items'] = ['pass-and-go', 'no-such-exercise', 'pass-and-go'];
    $library['series'][1]['lang'] = 'en';

    expect(libraryErrors($library))->toBe([
        'series.0 "passing": items.1: "no-such-exercise" is not an item of the file in nl.',
        'series.0 "passing": items.2: "pass-and-go" is in the series twice.',
        'series.1 "crossing": items.0: "cross-in-pairs" is not an item of the file in en.',
        'series.1 "crossing": items.1: "stop-the-cross" is not an item of the file in en.',
    ]);
});

test('every error is found, not only the first', function () {
    $library = withField('items', 0, 'title', null);
    $library['items'][2]['level'] = 2;
    $library['series'][1]['position'] = null;

    expect(libraryErrors($library))->toBe([
        'items.0 "cross-in-pairs": title is missing.',
        'items.2 "pass-in-pairs": level is not a string.',
        'series.1 "crossing": position is not a whole number.',
    ]);
});

test('a series is not checked against broken items', function () {
    // cross-in-pairs is in both series; with its item broken, that would be
    // two more errors, and both beside the point.
    expect(libraryErrors(withField('items', 0, 'lang', null)))
        ->toBe(['items.0 "cross-in-pairs": lang is missing.']);
});

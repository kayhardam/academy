<?php

use App\Casts\Jsonb;
use App\Models\Exercise;

// Eloquent hands compare() the two values as stored: JSON text. PostgreSQL
// writes jsonb back with its own order of keys and its own spaces.

test('objects are equal with their keys in another order, at every depth', function () {
    $written = '{"v":2,"court":"half","frames":[{"text":"LO","players":{"a":1,"b":2}}]}';
    $stored = '{"v": 2, "court": "half", "frames": [{"text": "LO", "players": {"b": 2, "a": 1}}]}';

    expect((new Jsonb)->compare(new Exercise, 'board', $written, $stored))->toBeTrue();
});

test('a change is a change', function (string $first, string $second) {
    expect((new Jsonb)->compare(new Exercise, 'board', $first, $second))->toBeFalse();
})->with([
    'another value' => ['{"a": 1}', '{"a": 2}'],
    'another key' => ['{"a": 1}', '{"b": 1}'],
    'a key more' => ['{"a": 1}', '{"a": 1, "b": 1}'],
    // The order of a list is part of it: the steps of a board, the ages.
    'a list in another order' => ['["u12", "u14"]', '["u14", "u12"]'],
    'a number of another type' => ['{"x": 1}', '{"x": 1.0}'],
    'a number as a string' => ['{"x": 1}', '{"x": "1"}'],
]);

test('null is only equal to null', function () {
    $cast = new Jsonb;

    expect($cast->compare(new Exercise, 'board', null, null))->toBeTrue()
        ->and($cast->compare(new Exercise, 'board', null, '{}'))->toBeFalse()
        ->and($cast->compare(new Exercise, 'board', '[]', null))->toBeFalse();
});

test('what is written comes back the same', function () {
    $cast = new Jsonb;
    $board = ['x' => 1.0, 'y' => 12.5, 'text' => 'Speler één / LO', 'cones' => []];

    $stored = $cast->set(new Exercise, 'board', $board, []);

    expect($stored)->toBe('{"x":1.0,"y":12.5,"text":"Speler één / LO","cones":[]}')
        ->and($cast->get(new Exercise, 'board', $stored, []))->toBe($board)
        ->and($cast->set(new Exercise, 'board', null, []))->toBeNull()
        ->and($cast->get(new Exercise, 'board', null, []))->toBeNull();
});

<?php

use App\Models\Exercise;
use App\Models\Series;
use Illuminate\Support\Facades\DB;

// The models without the import: the rows come from the fixture, written with
// forceCreate() so these tests ask nothing of $fillable.

/** An item of the fixture as an exercise, its page path as canonical_path. */
function fixtureExercise(string $slug): Exercise
{
    $item = collect(libraryFixture()['items'])->firstWhere('slug', $slug)
        ?? throw new InvalidArgumentException("The fixture has no item {$slug}");
    $item['canonical_path'] = $item['path'];
    unset($item['path']);

    return Exercise::forceCreate($item);
}

/** A series of the fixture, without its exercises: a test attaches those itself. */
function fixtureSeries(string $slug): Series
{
    $series = collect(libraryFixture()['series'])->firstWhere('slug', $slug)
        ?? throw new InvalidArgumentException("The fixture has no series {$slug}");
    unset($series['items']);

    return Series::forceCreate($series);
}

test('a series gives its exercises in the order of their position', function () {
    // Made in another order than the series has, so neither the id nor the
    // slug gives the order of the series.
    $crossInPairs = fixtureExercise('cross-in-pairs');
    $passInPairs = fixtureExercise('pass-in-pairs');
    $passAndGo = fixtureExercise('pass-and-go');
    $series = fixtureSeries('passing');

    $series->exercises()->attach([
        $passInPairs->id => ['position' => 2],
        $crossInPairs->id => ['position' => 3],
        $passAndGo->id => ['position' => 1],
    ]);

    $exercises = $series->exercises;

    expect($exercises->pluck('slug')->all())
        ->toBe(['pass-and-go', 'pass-in-pairs', 'cross-in-pairs'])
        ->and($exercises->pluck('pivot.position')->all())
        ->toBe([1, 2, 3]);
});

test('an exercise knows its series', function () {
    $crossInPairs = fixtureExercise('cross-in-pairs');
    $passAndGo = fixtureExercise('pass-and-go');
    $passing = fixtureSeries('passing');
    $crossing = fixtureSeries('crossing');

    $passing->exercises()->attach([
        $passAndGo->id => ['position' => 1],
        $crossInPairs->id => ['position' => 2],
    ]);
    $crossing->exercises()->attach($crossInPairs->id, ['position' => 1]);

    expect($crossInPairs->series->pluck('slug')->all())
        ->toEqualCanonicalizing(['passing', 'crossing'])
        ->and($passAndGo->series->pluck('slug')->all())
        ->toBe(['passing']);
});

test('an archived exercise does not count, but keeps its row', function () {
    $passAndGo = fixtureExercise('pass-and-go');
    $passInPairs = fixtureExercise('pass-in-pairs');
    $series = fixtureSeries('passing');
    $series->exercises()->attach([
        $passAndGo->id => ['position' => 1],
        $passInPairs->id => ['position' => 2],
    ]);

    // Archived in the table itself, so the test holds for any way the model
    // leaves archived exercises out.
    DB::table('exercises')
        ->where('id', $passInPairs->id)
        ->update(['archived_at' => now()]);

    expect($series->exercises->pluck('slug')->all())->toBe(['pass-and-go'])
        ->and(Exercise::pluck('slug')->all())->toBe(['pass-and-go'])
        ->and(Exercise::find($passInPairs->id))->toBeNull()
        ->and(DB::table('exercises')->where('id', $passInPairs->id)->value('archived_at'))
        ->not->toBeNull();
});

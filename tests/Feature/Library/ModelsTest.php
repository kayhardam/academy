<?php

use App\Models\Exercise;
use App\Models\Series;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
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

// Below: added in session 2, with the data model.

test('lang and slug are unique, for series and for exercises', function () {
    $passing = fixtureSeries('passing');
    $passAndGo = fixtureExercise('pass-and-go');

    // Each in a transaction of its own: after an error, PostgreSQL refuses
    // every next statement in the transaction where it happened.
    expect(fn () => DB::transaction(fn () => fixtureSeries('passing')))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => DB::transaction(fn () => fixtureExercise('pass-and-go')))
        ->toThrow(UniqueConstraintViolationException::class);

    // The same slug in another language is another row.
    $passing->replicate()->forceFill(['lang' => 'en'])->save();
    $passAndGo->replicate()->forceFill(['lang' => 'en'])->save();

    expect(Series::where('slug', 'passing')->pluck('lang')->all())->toEqualCanonicalizing(['nl', 'en'])
        ->and(Exercise::where('slug', 'pass-and-go')->pluck('lang')->all())->toEqualCanonicalizing(['nl', 'en']);
});

test('a series has each exercise once and one exercise per position', function () {
    $passAndGo = fixtureExercise('pass-and-go');
    $passInPairs = fixtureExercise('pass-in-pairs');
    $series = fixtureSeries('passing');
    $series->exercises()->attach($passAndGo->id, ['position' => 1]);

    expect(fn () => DB::transaction(fn () => $series->exercises()->attach($passAndGo->id, ['position' => 2])))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => DB::transaction(fn () => $series->exercises()->attach($passInPairs->id, ['position' => 1])))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('an exercise in a series can not be deleted, a series can, with its links', function () {
    $passAndGo = fixtureExercise('pass-and-go');
    $series = fixtureSeries('passing');
    $series->exercises()->attach($passAndGo->id, ['position' => 1]);

    // Archived, never deleted: the database refuses the mistake.
    expect(fn () => DB::transaction(fn () => $passAndGo->delete()))
        ->toThrow(QueryException::class, 'foreign key');

    $series->delete();

    expect(DB::table($series->exercises()->getTable())->count())->toBe(0)
        ->and(Exercise::count())->toBe(1);
});

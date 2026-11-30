<?php

use App\Models\Exercise;
use App\Models\Series;
use Illuminate\Support\Facades\DB;

// php artisan library:import --file=<path> reads a library.json; without
// --file it reads database/data/library.json. The fixture is
// tests/fixtures/library/library.json (see libraryFixture() in tests/Pest.php).

/** A folder of this test process for the files the tests write. */
function importDir(): string
{
    return sys_get_temp_dir().'/library-import-'.getmypid();
}

/** A library written to a file of its own; a string is written as it is, to make a broken file. */
function libraryFile(array|string $library): string
{
    if (! is_dir(importDir())) {
        mkdir(importDir());
    }
    $path = importDir().'/'.bin2hex(random_bytes(6)).'.json';
    file_put_contents($path, is_string($library)
        ? $library
        : json_encode($library, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    return $path;
}

afterEach(function () {
    foreach (glob(importDir().'/*.json') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir(importDir())) {
        rmdir(importDir());
    }
});

/** The table between series and exercises, by the name the relation gives it. */
function pivotTable(): string
{
    return (new Series)->exercises()->getTable();
}

/** Every row of the three tables, ids and timestamps included: what a test compares to see that nothing changed. */
function librarySnapshot(): array
{
    return [
        'series' => DB::table('series')->orderBy('id')->get()->all(),
        'exercises' => DB::table('exercises')->orderBy('id')->get()->all(),
        'links' => DB::table(pivotTable())->orderBy('series_id')->orderBy('position')->get()->all(),
    ];
}

/**
 * A series as its table holds it, archived exercises included: [position => slug].
 *
 * @return array<int, string>
 */
function seriesItems(string $slug): array
{
    $pivot = pivotTable();

    return DB::table($pivot)
        ->join('series', 'series.id', '=', "{$pivot}.series_id")
        ->join('exercises', 'exercises.id', '=', "{$pivot}.exercise_id")
        ->where('series.slug', $slug)
        ->orderBy("{$pivot}.position")
        ->pluck('exercises.slug', "{$pivot}.position")
        ->all();
}

/**
 * The items as a series holds them: [1 => first slug, 2 => second, …].
 *
 * @param  list<string>  $items
 * @return array<int, string>
 */
function inPositions(array $items): array
{
    return array_combine(range(1, count($items)), $items);
}

/** The position in the fixture of an item or a series; fails when there is none, so a test can't pass by accident. */
function fixtureIndex(array $list, string $slug): int
{
    $index = array_search($slug, array_column($list, 'slug'), true);
    if ($index === false) {
        throw new InvalidArgumentException("The fixture has no {$slug}");
    }

    return $index;
}

/** The library with fields of one item changed. */
function withItem(array $library, string $slug, array $fields): array
{
    $index = fixtureIndex($library['items'], $slug);
    $library['items'][$index] = [...$library['items'][$index], ...$fields];

    return $library;
}

/** The library with other items in one series. */
function withSeriesItems(array $library, string $slug, array $items): array
{
    $library['series'][fixtureIndex($library['series'], $slug)]['items'] = $items;

    return $library;
}

/** The library without an item: gone from the items and from every series, as the export would write it. */
function withoutItem(array $library, string $slug): array
{
    array_splice($library['items'], fixtureIndex($library['items'], $slug), 1);
    $library['series'] = array_map(
        fn (array $series) => [...$series, 'items' => array_values(array_diff($series['items'], [$slug]))],
        $library['series'],
    );

    return $library;
}

test('the first run fills the tables from library.json', function () {
    $library = libraryFixture();

    $this->artisan('library:import', ['--file' => libraryFile($library)])->assertSuccessful();

    expect(Series::count())->toBe(2)
        ->and(Exercise::count())->toBe(4)
        ->and(DB::table(pivotTable())->count())->toBe(5);

    foreach ($library['items'] as $item) {
        $exercise = Exercise::where('lang', $item['lang'])->where('slug', $item['slug'])->sole();

        expect($exercise->only(['type', 'title', 'category', 'ages', 'level', 'summary', 'link', 'canonical_path', 'archived_at']))
            ->toBe([
                'type' => $item['type'],
                'title' => $item['title'],
                'category' => $item['category'],
                'ages' => $item['ages'],
                'level' => $item['level'],
                'summary' => $item['summary'],
                // Copied as the export wrote it, never encoded again.
                'link' => $item['link'],
                'canonical_path' => $item['path'],
                'archived_at' => null,
            ])
            // jsonb keeps its own order of keys: equal, not identical.
            ->and($exercise->details)->toEqual($item['details'])
            ->and($exercise->board)->toEqual($item['board']);
    }

    foreach ($library['series'] as $data) {
        $series = Series::where('lang', $data['lang'])->where('slug', $data['slug'])->sole();

        expect($series->only(['title', 'summary', 'ages', 'position']))
            ->toBe([
                'title' => $data['title'],
                'summary' => $data['summary'],
                'ages' => $data['ages'],
                'position' => $data['position'],
            ])
            ->and($series->exercises->pluck('slug')->all())->toBe($data['items'])
            ->and(seriesItems($data['slug']))->toBe(inPositions($data['items']));
    }
});

test('a second run changes nothing', function () {
    $file = libraryFile(libraryFixture());
    $this->artisan('library:import', ['--file' => $file])->assertSuccessful();
    $before = librarySnapshot();

    $this->travel(1)->hours();
    $this->artisan('library:import', ['--file' => $file])->assertSuccessful();

    expect(librarySnapshot())->toEqual($before);
});

test('a changed title is updated in the same row', function () {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $id = Exercise::where('slug', 'cross-in-pairs')->value('id');
    $before = librarySnapshot();

    $this->travel(1)->hours();
    $changed = withItem(libraryFixture(), 'cross-in-pairs', ['title' => 'Kruisen in drietallen']);
    $this->artisan('library:import', ['--file' => libraryFile($changed)])->assertSuccessful();

    $exercise = Exercise::where('slug', 'cross-in-pairs')->sole();
    $after = librarySnapshot();

    expect($exercise->id)->toBe($id)
        ->and($exercise->title)->toBe('Kruisen in drietallen')
        ->and($after['series'])->toEqual($before['series'])
        ->and($after['links'])->toEqual($before['links'])
        ->and(collect($after['exercises'])->where('id', '!=', $id)->values()->all())
        ->toEqual(collect($before['exercises'])->where('id', '!=', $id)->values()->all());
});

test('an exercise that is gone from library.json is archived, not deleted', function () {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $id = Exercise::where('slug', 'pass-in-pairs')->value('id');

    $without = libraryFile(withoutItem(libraryFixture(), 'pass-in-pairs'));
    $this->artisan('library:import', ['--file' => $without])->assertSuccessful();

    $row = DB::table('exercises')->where('slug', 'pass-in-pairs')->first();

    expect($row->id)->toBe($id)
        ->and($row->archived_at)->not->toBeNull()
        ->and(Exercise::pluck('slug')->all())
        ->toEqualCanonicalizing(['cross-in-pairs', 'pass-and-go', 'stop-the-cross'])
        ->and(Series::where('slug', 'passing')->sole()->exercises->pluck('slug')->all())
        ->toBe(['pass-and-go', 'cross-in-pairs'])
        ->and(seriesItems('passing'))->toBe(inPositions(['pass-and-go', 'cross-in-pairs']));

    // Archived once: a next run keeps the date.
    $this->travel(1)->hours();
    $this->artisan('library:import', ['--file' => $without])->assertSuccessful();

    expect(DB::table('exercises')->where('id', $id)->value('archived_at'))->toBe($row->archived_at);
});

test('an archived exercise that is back in library.json counts again, with the same id', function () {
    $full = libraryFile(libraryFixture());
    $this->artisan('library:import', ['--file' => $full])->assertSuccessful();
    $id = Exercise::where('slug', 'pass-in-pairs')->value('id');
    $this->artisan('library:import', ['--file' => libraryFile(withoutItem(libraryFixture(), 'pass-in-pairs'))])
        ->assertSuccessful();

    $this->artisan('library:import', ['--file' => $full])->assertSuccessful();

    $items = ['pass-and-go', 'pass-in-pairs', 'cross-in-pairs'];
    $exercise = Exercise::where('slug', 'pass-in-pairs')->sole();

    expect($exercise->id)->toBe($id)
        ->and($exercise->archived_at)->toBeNull()
        ->and(Series::where('slug', 'passing')->sole()->exercises->pluck('slug')->all())->toBe($items)
        ->and(seriesItems('passing'))->toBe(inPositions($items));
});

test('a changed series is updated', function (array $items) {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $id = Series::where('slug', 'passing')->value('id');
    $crossing = seriesItems('crossing');

    $changed = withSeriesItems(libraryFixture(), 'passing', $items);
    $this->artisan('library:import', ['--file' => libraryFile($changed)])->assertSuccessful();

    expect(Series::where('slug', 'passing')->value('id'))->toBe($id)
        ->and(Series::where('slug', 'passing')->sole()->exercises->pluck('slug')->all())->toBe($items)
        ->and(seriesItems('passing'))->toBe(inPositions($items))
        ->and(seriesItems('crossing'))->toBe($crossing);
})->with([
    'with one exercise more' => [['pass-and-go', 'pass-in-pairs', 'cross-in-pairs', 'stop-the-cross']],
    // Each exercise takes a position the other one has: the unique index on
    // the series and the position must not stop that.
    'with two exercises swapped' => [['pass-in-pairs', 'pass-and-go', 'cross-in-pairs']],
]);

test('a broken file leaves the database as it was and fails', function (array|string|null $library, ?string $says) {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $before = librarySnapshot();
    $this->travel(1)->hours();

    $file = $library === null ? importDir().'/missing.json' : libraryFile($library);

    $this->artisan('library:import', ['--file' => $file])
        ->expectsOutputToContain($says ?? $file)
        ->assertFailed();

    expect(librarySnapshot())->toEqual($before);
})->with([
    'a file that is not there' => [null, null],
    'a file that is not JSON' => ['{"items": [', null],
    // A change before the error: only one transaction keeps it out.
    'a series that names an unknown exercise, after a changed title' => [
        withSeriesItems(
            withItem(libraryFixture(), 'pass-and-go', ['title' => 'Een nieuwe titel']),
            'crossing',
            ['cross-in-pairs', 'no-such-exercise'],
        ),
        'no-such-exercise',
    ],
]);

// Below: added in session 2, for Kay's decisions A and C and for what the
// command says.

test('a series that is gone from library.json is deleted, with its links', function () {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $id = Series::where('slug', 'crossing')->value('id');

    $library = libraryFixture();
    array_splice($library['series'], fixtureIndex($library['series'], 'crossing'), 1);
    $this->artisan('library:import', ['--file' => libraryFile($library)])->assertSuccessful();

    expect(Series::pluck('slug')->all())->toBe(['passing'])
        ->and(DB::table(pivotTable())->where('series_id', $id)->count())->toBe(0)
        ->and(seriesItems('passing'))->toBe(inPositions(['pass-and-go', 'pass-in-pairs', 'cross-in-pairs']))
        // Its exercises stay: they are still in library.json.
        ->and(Exercise::count())->toBe(4);
});

test('a file without exercises leaves the database as it was and fails', function () {
    $this->artisan('library:import', ['--file' => libraryFile(libraryFixture())])->assertSuccessful();
    $before = librarySnapshot();
    $this->travel(1)->hours();

    $this->artisan('library:import', ['--file' => libraryFile(['items' => [], 'series' => []])])
        ->expectsOutputToContain('items: there are no exercises.')
        ->assertFailed();

    expect(librarySnapshot())->toEqual($before);
});

test('the import says what it changed', function () {
    $file = libraryFile(libraryFixture());

    $this->artisan('library:import', ['--file' => $file])
        ->expectsOutput("Imported: {$file}")
        ->expectsOutput('Exercises (4): new nl/cross-in-pairs, nl/pass-and-go, nl/pass-in-pairs, nl/stop-the-cross.')
        ->expectsOutput('Series (2): new nl/passing, nl/crossing.')
        ->assertSuccessful();

    $this->artisan('library:import', ['--file' => $file])
        ->expectsOutput('Exercises (4): no changes.')
        ->expectsOutput('Series (2): no changes.')
        ->assertSuccessful();

    $changed = withoutItem(withItem(libraryFixture(), 'cross-in-pairs', ['title' => 'Kruisen in drietallen']), 'pass-in-pairs');
    $this->artisan('library:import', ['--file' => libraryFile($changed)])
        ->expectsOutput('Exercises (3): updated nl/cross-in-pairs; archived nl/pass-in-pairs.')
        ->expectsOutput('Series (2): updated nl/passing.')
        ->assertSuccessful();

    $this->artisan('library:import', ['--file' => $file])
        ->expectsOutput('Exercises (4): updated nl/cross-in-pairs; back from the archive nl/pass-in-pairs.')
        ->assertSuccessful();
});

test('an error is one line each, after a line that says nothing changed', function () {
    $library = libraryFixture();
    $library['items'][0]['title'] = null;
    $library['series'][1]['position'] = 'third';
    $file = libraryFile($library);

    $this->artisan('library:import', ['--file' => $file])
        ->expectsOutput("Not imported, the database is unchanged: {$file}")
        ->expectsOutput('items.0 "cross-in-pairs": title is not a string.')
        ->expectsOutput('series.1 "crossing": position is not a whole number.')
        ->assertExitCode(1);
});

test('without --file it reads database/data/library.json', function () {
    $this->app->useDatabasePath(importDir());
    mkdir(importDir().'/data', recursive: true);
    $path = importDir().'/data/library.json';

    try {
        $this->artisan('library:import')
            ->expectsOutput("Not imported, the database is unchanged: {$path}")
            ->expectsOutput("{$path} does not exist. npm run export makes it.")
            ->assertFailed();

        file_put_contents($path, json_encode(libraryFixture(), JSON_THROW_ON_ERROR));
        $this->artisan('library:import')->expectsOutput("Imported: {$path}")->assertSuccessful();

        expect(Exercise::count())->toBe(4);
    } finally {
        @unlink($path);
        @rmdir(importDir().'/data');
    }
});

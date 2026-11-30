<?php

namespace App\Library;

use App\Models\Exercise;
use App\Models\Scopes\NotArchivedScope;
use App\Models\Series;
use Illuminate\Support\Facades\DB;

/**
 * Writes a library to the tables series, exercises and exercise_series.
 *
 * All of it in one transaction, or nothing. A row that is already as the
 * library has it is not written again, so a second run changes nothing,
 * updated_at included.
 *
 * @phpstan-import-type Item from Library
 * @phpstan-import-type SeriesData from Library
 */
final class LibraryImporter
{
    public function import(Library $library): ImportResult
    {
        return DB::transaction(function () use ($library): ImportResult {
            $result = new ImportResult;
            $exerciseIds = $this->importExercises($library->items, $result);
            $this->importSeries($library->series, $exerciseIds, $result);

            return $result;
        });
    }

    /**
     * Creates and updates the exercises of the library, archives those that
     * are gone from it, and brings back archived ones that are in it again.
     *
     * @param  list<Item>  $items
     * @return array<string, int> the id of every exercise of the library, by Library::key()
     */
    private function importExercises(array $items, ImportResult $result): array
    {
        $existing = Exercise::withoutGlobalScope(NotArchivedScope::class)
            ->get()
            ->keyBy(fn (Exercise $exercise) => Library::key($exercise->lang, $exercise->slug));

        $ids = [];
        foreach ($items as $item) {
            $key = Library::key($item['lang'], $item['slug']);
            $exercise = $existing->pull($key) ?? new Exercise;
            $wasArchived = $exercise->archived_at !== null;

            $exercise->fill([
                'lang' => $item['lang'],
                'slug' => $item['slug'],
                'type' => $item['type'],
                'title' => $item['title'],
                'category' => $item['category'],
                'ages' => $item['ages'],
                'level' => $item['level'],
                'summary' => $item['summary'],
                'details' => $item['details'],
                'board' => $item['board'],
                // Copied as the export wrote it with encode(), never built here.
                'link' => $item['link'],
                'canonical_path' => $item['path'],
            ]);
            $exercise->archived_at = null;

            match (true) {
                ! $exercise->exists => $result->exercises['new'][] = $key,
                $wasArchived => $result->exercises['back from the archive'][] = $key,
                $exercise->isDirty() => $result->exercises['updated'][] = $key,
                default => null,
            };

            $exercise->save();
            $ids[$key] = $exercise->id;
        }

        // What is left is gone from the library. Archived once, it keeps its date.
        foreach ($existing as $key => $exercise) {
            if ($exercise->archived_at === null) {
                $exercise->archived_at = now();
                $exercise->save();
                $result->exercises['archived'][] = $key;
            }
        }

        return $ids;
    }

    /**
     * Creates and updates the series of the library with their exercises,
     * and deletes those that are gone from it, with their links.
     *
     * @param  list<SeriesData>  $seriesList
     * @param  array<string, int>  $exerciseIds
     */
    private function importSeries(array $seriesList, array $exerciseIds, ImportResult $result): void
    {
        $existing = Series::all()
            ->keyBy(fn (Series $series) => Library::key($series->lang, $series->slug));

        foreach ($seriesList as $data) {
            $key = Library::key($data['lang'], $data['slug']);
            $series = $existing->pull($key) ?? new Series;

            $series->fill([
                'lang' => $data['lang'],
                'slug' => $data['slug'],
                'title' => $data['title'],
                'summary' => $data['summary'],
                'ages' => $data['ages'],
                'position' => $data['position'],
            ]);
            $isNew = ! $series->exists;
            $isChanged = $series->isDirty();
            $series->save();

            $ids = array_map(fn (string $slug) => $exerciseIds[Library::key($data['lang'], $slug)], $data['items']);
            $linksChanged = $this->link($series, $ids);

            match (true) {
                $isNew => $result->series['new'][] = $key,
                $isChanged || $linksChanged => $result->series['updated'][] = $key,
                default => null,
            };
        }

        // What is left is gone from the library. The database deletes its
        // links with it (cascadeOnDelete in the migration).
        foreach ($existing as $key => $series) {
            $series->delete();
            $result->series['deleted'][] = $key;
        }
    }

    /**
     * Gives the series these exercises, in this order. Unchanged links are
     * left alone; changed ones are written again as a whole, so two
     * exercises can swap places without a moment where two have one position.
     *
     * @param  list<int>  $exerciseIds
     * @return bool whether the links changed
     */
    private function link(Series $series, array $exerciseIds): bool
    {
        $relation = $series->exercises();
        $current = $relation->newPivotQuery()->orderBy('position')->pluck('exercise_id')->all();
        if ($current === $exerciseIds) {
            return false;
        }

        $relation->detach();
        $rows = [];
        foreach ($exerciseIds as $index => $id) {
            $rows[$id] = ['position' => $index + 1];
        }
        $relation->attach($rows);

        return true;
    }
}

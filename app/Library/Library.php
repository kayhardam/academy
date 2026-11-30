<?php

namespace App\Library;

use JsonException;

/**
 * library.json, read and checked: what library:import writes to the tables.
 *
 * The export (scripts/export-library.mjs) checks the content with the rules of
 * the Coachboard. This checks only what the import relies on: the fields and
 * their types, each lang and slug once, at least one exercise, and series that
 * name exercises of the file, each once. A second copy of the content rules
 * would become a second truth.
 *
 * @phpstan-type Item array{lang: string, slug: string, type: string, title: string, category: string, ages: list<string>, level: string, summary: string, details: array<array-key, mixed>, board: array<array-key, mixed>, link: string, path: string}
 * @phpstan-type SeriesData array{lang: string, slug: string, title: string, summary: string, ages: list<string>, position: int, items: list<string>}
 */
final readonly class Library
{
    /** The fields of an item, and what each must be. */
    private const ITEM_FIELDS = [
        'lang' => 'key',
        'slug' => 'key',
        'type' => 'string',
        'title' => 'string',
        'category' => 'string',
        'ages' => 'strings',
        'level' => 'string',
        'summary' => 'string',
        'details' => 'object',
        'board' => 'object',
        'link' => 'string',
        'path' => 'string',
    ];

    /** The fields of a series, and what each must be. */
    private const SERIES_FIELDS = [
        'lang' => 'key',
        'slug' => 'key',
        'title' => 'string',
        'summary' => 'string',
        'ages' => 'strings',
        'position' => 'int',
        'items' => 'strings',
    ];

    /**
     * @param  list<Item>  $items
     * @param  list<SeriesData>  $series
     */
    private function __construct(
        public array $items,
        public array $series,
    ) {}

    /**
     * @throws InvalidLibrary
     */
    public static function fromFile(string $path): self
    {
        if (! is_file($path)) {
            throw new InvalidLibrary(["{$path} does not exist. npm run export makes it."]);
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new InvalidLibrary(["{$path} can't be read."]);
        }

        try {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidLibrary(["{$path} is not JSON: {$e->getMessage()}."]);
        }

        return self::fromArray($data);
    }

    /**
     * The decoded library.json.
     *
     * @throws InvalidLibrary with every error, not only the first
     */
    public static function fromArray(mixed $data): self
    {
        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidLibrary(['The file holds no object with items and series.']);
        }

        $errors = [];
        $items = self::items($data['items'] ?? null, $errors);
        // With broken items, every series would name "unknown" exercises: noise.
        $series = self::series($data['series'] ?? null, $errors === [] ? $items : null, $errors);

        if ($errors !== []) {
            throw new InvalidLibrary($errors);
        }

        return new self($items, $series);
    }

    /**
     * @param  list<string>  $errors
     * @return list<Item>
     */
    private static function items(mixed $list, array &$errors): array
    {
        if (! is_array($list) || ! array_is_list($list)) {
            $errors[] = 'items: is not a list.';

            return [];
        }
        if ($list === []) {
            // An export gone wrong would otherwise archive every exercise.
            $errors[] = 'items: there are no exercises.';

            return [];
        }

        $items = [];
        $seen = [];
        foreach ($list as $i => $data) {
            $where = self::where('items', $i, $data);
            $fieldErrors = self::fieldErrors($data, self::ITEM_FIELDS);
            foreach ($fieldErrors as $error) {
                $errors[] = "{$where}: {$error}";
            }
            if ($fieldErrors !== []) {
                continue;
            }

            /** @var Item $item checked above, without the fields the import does not use */
            $item = array_intersect_key($data, self::ITEM_FIELDS);
            $key = self::key($item['lang'], $item['slug']);
            if (isset($seen[$key])) {
                $errors[] = "{$where}: {$item['lang']}/{$item['slug']} is also {$seen[$key]}.";

                continue;
            }
            $seen[$key] = "items.{$i}";
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param  list<Item>|null  $items  null when the items have errors: the
     *                                  series' exercises are then not looked up
     * @param  list<string>  $errors
     * @return list<SeriesData>
     */
    private static function series(mixed $list, ?array $items, array &$errors): array
    {
        if (! is_array($list) || ! array_is_list($list)) {
            $errors[] = 'series: is not a list.';

            return [];
        }

        $known = null;
        foreach ($items ?? [] as $item) {
            $known[self::key($item['lang'], $item['slug'])] = true;
        }

        $series = [];
        $seen = [];
        foreach ($list as $i => $data) {
            $where = self::where('series', $i, $data);
            $fieldErrors = self::fieldErrors($data, self::SERIES_FIELDS);
            foreach ($fieldErrors as $error) {
                $errors[] = "{$where}: {$error}";
            }
            if ($fieldErrors !== []) {
                continue;
            }

            /** @var SeriesData $one checked above, without the fields the import does not use */
            $one = array_intersect_key($data, self::SERIES_FIELDS);
            $key = self::key($one['lang'], $one['slug']);
            if (isset($seen[$key])) {
                $errors[] = "{$where}: {$one['lang']}/{$one['slug']} is also {$seen[$key]}.";

                continue;
            }
            $seen[$key] = "series.{$i}";

            $itemErrors = [];
            foreach ($one['items'] as $j => $slug) {
                if ($known !== null && ! isset($known[self::key($one['lang'], $slug)])) {
                    $itemErrors[] = "{$where}: items.{$j}: \"{$slug}\" is not an item of the file in {$one['lang']}.";
                } elseif (array_search($slug, $one['items'], true) !== $j) {
                    $itemErrors[] = "{$where}: items.{$j}: \"{$slug}\" is in the series twice.";
                }
            }
            array_push($errors, ...$itemErrors);
            if ($itemErrors === []) {
                $series[] = $one;
            }
        }

        return $series;
    }

    /**
     * What is wrong with the fields of an object, as "field is …".
     *
     * @param  array<string, 'key'|'string'|'strings'|'object'|'int'>  $fields
     * @return list<string>
     */
    private static function fieldErrors(mixed $data, array $fields): array
    {
        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            return ['is not an object.'];
        }

        $errors = [];
        foreach ($fields as $name => $kind) {
            if (! array_key_exists($name, $data)) {
                $errors[] = "{$name} is missing.";

                continue;
            }

            $value = $data[$name];
            $error = match ($kind) {
                'key' => is_string($value) && $value !== '' ? null : 'is not a string with text',
                'string' => is_string($value) ? null : 'is not a string',
                'strings' => is_array($value) && array_is_list($value) && array_filter($value, is_string(...)) === $value
                    ? null : 'is not a list of strings',
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)) ? null : 'is not an object',
                'int' => is_int($value) ? null : 'is not a whole number',
            };
            if ($error !== null) {
                $errors[] = "{$name} {$error}.";
            }
        }

        return $errors;
    }

    /** Where in the file: "items.2", with the slug when it has one. */
    private static function where(string $list, int $index, mixed $data): string
    {
        $slug = is_array($data) && is_string($data['slug'] ?? null) && $data['slug'] !== ''
            ? " \"{$data['slug']}\""
            : '';

        return "{$list}.{$index}{$slug}";
    }

    public static function key(string $lang, string $slug): string
    {
        return "{$lang}/{$slug}";
    }
}

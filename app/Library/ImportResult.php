<?php

namespace App\Library;

/** What an import changed: per kind of change, the lang/slug of each row. */
final class ImportResult
{
    /** @var array<string, list<string>> */
    public array $exercises = ['new' => [], 'updated' => [], 'archived' => [], 'back from the archive' => []];

    /** @var array<string, list<string>> */
    public array $series = ['new' => [], 'updated' => [], 'deleted' => []];
}

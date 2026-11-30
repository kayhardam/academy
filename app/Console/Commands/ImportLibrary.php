<?php

namespace App\Console\Commands;

use App\Library\ImportResult;
use App\Library\InvalidLibrary;
use App\Library\Library;
use App\Library\LibraryImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('library:import {--file= : The file to read, instead of database/data/library.json}')]
#[Description('Write library.json, made by npm run export, to the tables series and exercises')]
class ImportLibrary extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LibraryImporter $importer): int
    {
        $file = $this->option('file');
        $path = is_string($file) && $file !== '' ? $file : database_path('data/library.json');

        try {
            $library = Library::fromFile($path);
        } catch (InvalidLibrary $e) {
            $this->error("Not imported, the database is unchanged: {$path}");
            foreach ($e->errors as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $result = $importer->import($library);

        $this->info("Imported: {$path}");
        $this->line($this->summary('Exercises', count($library->items), $result->exercises));
        $this->line($this->summary('Series', count($library->series), $result->series));

        return self::SUCCESS;
    }

    /**
     * "Exercises (4): updated nl/pass-and-go; archived nl/pass-in-pairs."
     *
     * @param  array<string, list<string>>  $changes
     *
     * @see ImportResult
     */
    private function summary(string $table, int $count, array $changes): string
    {
        $parts = [];
        foreach ($changes as $kind => $keys) {
            if ($keys !== []) {
                $parts[] = "{$kind} ".implode(', ', $keys);
            }
        }

        return "{$table} ({$count}): ".($parts === [] ? 'no changes.' : implode('; ', $parts).'.');
    }
}

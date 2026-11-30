<?php

namespace App\Library;

use RuntimeException;

/** library.json can't be imported: one line per error, for the person who runs the import. */
final class InvalidLibrary extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode("\n", $errors));
    }
}

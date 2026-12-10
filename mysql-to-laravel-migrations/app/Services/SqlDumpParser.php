<?php

namespace App\Services;

use Generator;

/**
 * Splits a SQL dump into statements, line by line.
 *
 * Lines starting with "--" are comments, and a line ending in a semicolon
 * closes the current statement. This covers what mysqldump writes for tables,
 * but not DELIMITER blocks.
 */
class SqlDumpParser
{
    /**
     * @param  iterable<string>  $lines
     * @return Generator<int, string>
     */
    public function statements(iterable $lines): Generator
    {
        $statement = '';

        foreach ($lines as $line) {
            if (str_starts_with($line, '--')) {
                continue;
            }

            $statement .= $line;

            if (str_ends_with(rtrim($line), ';')) {
                yield trim($statement);

                $statement = '';
            }
        }
    }
}

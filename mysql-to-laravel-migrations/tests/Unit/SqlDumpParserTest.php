<?php

namespace Tests\Unit;

use App\Services\SqlDumpParser;
use PHPUnit\Framework\TestCase;

class SqlDumpParserTest extends TestCase
{
    public function test_it_splits_on_semicolons_at_the_end_of_a_line(): void
    {
        $statements = $this->parse([
            "-- a comment\n",
            "CREATE TABLE `a` (\n",
            "  `note` varchar(10) DEFAULT 'x;y'\n",
            ");\r\n",
            "\n",
            "DROP TABLE `a`;\n",
        ]);

        $this->assertSame([
            "CREATE TABLE `a` (\n  `note` varchar(10) DEFAULT 'x;y'\n);",
            'DROP TABLE `a`;',
        ], $statements);
    }

    public function test_it_ignores_an_unterminated_statement(): void
    {
        $this->assertSame([], $this->parse(["SELECT 1\n"]));
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function parse(array $lines): array
    {
        return iterator_to_array((new SqlDumpParser)->statements($lines), false);
    }
}

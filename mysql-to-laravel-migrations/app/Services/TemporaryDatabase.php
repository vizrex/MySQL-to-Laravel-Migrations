<?php

namespace App\Services;

use App\Exceptions\DumpImportException;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SplFileObject;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * The scratch MySQL database that uploaded dumps are imported into.
 *
 * There is only one, shared by all users, so every use takes a lock, imports
 * the caller's own dump and empties the database again before releasing it.
 */
class TemporaryDatabase
{
    private const LOCK_NAME = 'temporary-database';

    private const LOCK_SECONDS = 300;

    private const WAIT_SECONDS = 30;

    public function __construct(private readonly SqlDumpParser $parser) {}

    /**
     * Import a dump and hand the names of its tables to the callback.
     *
     * @template TResult
     *
     * @param  Closure(list<string>): TResult  $callback
     * @return TResult
     *
     * @throws DumpImportException
     * @throws ServiceUnavailableHttpException
     */
    public function withDump(string $path, Closure $callback): mixed
    {
        try {
            return Cache::lock(self::LOCK_NAME, self::LOCK_SECONDS)->block(
                self::WAIT_SECONDS,
                function () use ($path, $callback) {
                    try {
                        $this->clear();
                        $this->import($path);

                        return $callback($this->tableNames());
                    } finally {
                        $this->clear();
                    }
                },
            );
        } catch (LockTimeoutException $e) {
            throw new ServiceUnavailableHttpException(
                self::WAIT_SECONDS,
                'The server is busy processing another dump. Please try again in a moment.',
                $e,
            );
        }
    }

    private function import(string $path): void
    {
        $connection = $this->connection();

        // Connect first, so that a misconfigured server is not reported to
        // the user as a problem with their dump.
        $connection->getPdo();

        foreach ($this->parser->statements(new SplFileObject($path)) as $statement) {
            try {
                $connection->unprepared($statement);
            } catch (QueryException $e) {
                throw new DumpImportException($e->getPrevious()?->getMessage() ?? 'Unable to run the dump.', previous: $e);
            }
        }

        // Discard any session settings or table locks left behind by the dump.
        DB::purge($connection->getName());
    }

    /**
     * @return list<string>
     */
    private function tableNames(): array
    {
        $connection = $this->connection();

        $tables = Schema::connection($connection->getName())
            ->getTableListing($connection->getDatabaseName(), schemaQualified: false);

        // The generator never writes a migration for Laravel's own log table.
        $tables = array_diff($tables, [config('database.migrations.table')]);

        sort($tables);

        return $tables;
    }

    /**
     * Drop everything in the database.
     *
     * Names are quoted here rather than by the schema builder, which reads a
     * dot as a schema separator. A table called "a.b" would never be dropped.
     */
    private function clear(): void
    {
        DB::purge(config('dumps.connection'));

        $connection = $this->connection();
        $database = $connection->getDatabaseName();

        $objects = $connection->select(
            "select table_name as name, if(table_type = 'VIEW', 'view', 'table') as type
                from information_schema.tables where table_schema = ?
            union all
            select routine_name, lower(routine_type)
                from information_schema.routines where routine_schema = ?",
            [$database, $database],
        );

        $connection->statement('set foreign_key_checks = 0');

        foreach ($objects as $object) {
            $connection->statement(sprintf('drop %s if exists `%s`', $object->type, str_replace('`', '``', $object->name)));
        }

        $connection->statement('set foreign_key_checks = 1');
    }

    private function connection(): Connection
    {
        return DB::connection(config('dumps.connection'));
    }
}

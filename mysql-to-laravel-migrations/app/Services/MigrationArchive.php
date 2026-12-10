<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Generates migrations for tables in the temporary database and zips them.
 */
class MigrationArchive
{
    /**
     * @param  list<string>  $tables
     * @return string Path to the zip file. The caller is responsible for deleting it.
     */
    public function create(array $tables): string
    {
        $connection = config('dumps.connection');
        $directory = Storage::disk('local')->path('migrations/'.Str::uuid());
        $zipPath = $directory.'.zip';

        File::ensureDirectoryExists($directory);

        try {
            $exitCode = Artisan::call('migrate:generate', [
                '--connection' => $connection,
                '--tables' => implode(',', $tables),
                '--path' => $directory,
                '--default-index-names' => true,
                '--default-fk-names' => true,
                '--skip-views' => true,
                '--skip-proc' => true,
                '--skip-log' => true,
                '--no-interaction' => true,
            ]);

            if ($exitCode !== 0) {
                throw new RuntimeException('Migration generation failed: '.Artisan::output());
            }

            $this->removeConnectionName($directory, $connection);
            $this->zip($directory, $zipPath);
        } finally {
            File::deleteDirectory($directory);
        }

        return $zipPath;
    }

    /**
     * The generator pins each migration to the connection it read from. That
     * connection only exists here, so strip it from the files.
     */
    private function removeConnectionName(string $directory, string $connection): void
    {
        foreach (File::files($directory) as $file) {
            File::put(
                $file->getPathname(),
                str_replace("::connection('{$connection}')->", '::', File::get($file->getPathname())),
            );
        }
    }

    private function zip(string $directory, string $zipPath): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create {$zipPath}.");
        }

        foreach (File::files($directory) as $file) {
            $zip->addFile($file->getPathname(), $file->getFilename());
        }

        if (! $zip->close()) {
            throw new RuntimeException("Unable to write {$zipPath}.");
        }
    }
}

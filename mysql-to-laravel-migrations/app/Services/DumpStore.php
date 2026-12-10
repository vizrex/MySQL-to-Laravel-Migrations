<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Keeps track of the dump each user has uploaded.
 *
 * The file name lives in the session and is never accepted from the request.
 */
class DumpStore
{
    private const DIRECTORY = 'dumps';

    private const SESSION_KEY = 'dump';

    /**
     * Store an upload, replacing the user's previous one.
     */
    public function put(UploadedFile $file): void
    {
        $this->deleteExpired();
        $this->forget();

        session()->put(self::SESSION_KEY, $file->storeAs(self::DIRECTORY, Str::uuid().'.sql', 'local'));
    }

    /**
     * Absolute path of the current user's dump, if there is one.
     */
    public function path(): ?string
    {
        $file = session(self::SESSION_KEY);

        return $file && $this->disk()->exists($file) ? $this->disk()->path($file) : null;
    }

    public function forget(): void
    {
        if ($file = session()->pull(self::SESSION_KEY)) {
            $this->disk()->delete($file);
        }
    }

    private function deleteExpired(): void
    {
        $cutoff = now()->subHours(config('dumps.retention_hours'))->getTimestamp();

        foreach ($this->disk()->files(self::DIRECTORY) as $file) {
            if ($this->disk()->lastModified($file) < $cutoff) {
                $this->disk()->delete($file);
            }
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}

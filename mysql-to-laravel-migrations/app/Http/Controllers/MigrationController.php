<?php

namespace App\Http\Controllers;

use App\Exceptions\DumpImportException;
use App\Http\Requests\GenerateMigrationsRequest;
use App\Http\Requests\UploadDumpRequest;
use App\Services\DumpStore;
use App\Services\MigrationArchive;
use App\Services\TemporaryDatabase;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MigrationController extends Controller
{
    public function __construct(
        private readonly DumpStore $dumps,
        private readonly TemporaryDatabase $database,
    ) {}

    /**
     * Accept a dump file and show the page that processes it.
     */
    public function upload(UploadDumpRequest $request): View
    {
        $this->dumps->put($request->file('dump'));

        return view('migrations.processing');
    }

    /**
     * Import the uploaded dump and list its tables.
     */
    public function process(): JsonResponse
    {
        return response()->json([
            'tables' => $this->withUploadedDump(fn (array $tables) => $tables),
        ]);
    }

    /**
     * Download the migrations for the selected tables as a zip file.
     */
    public function generate(GenerateMigrationsRequest $request, MigrationArchive $archive): BinaryFileResponse
    {
        $selected = array_values($request->validated('tables'));

        $zipPath = $this->withUploadedDump(function (array $tables) use ($selected, $archive) {
            if (array_diff($selected, $tables) !== []) {
                $this->fail('tables', 'One or more of the selected tables are not in the uploaded dump.');
            }

            return $archive->create($selected);
        });

        return response()->download($zipPath, 'migrations.zip')->deleteFileAfterSend();
    }

    /**
     * @param  Closure(list<string>): mixed  $callback
     */
    private function withUploadedDump(Closure $callback): mixed
    {
        $path = $this->dumps->path()
            ?? $this->fail('dump', 'Please upload a dump file first.');

        try {
            return $this->database->withDump($path, $callback);
        } catch (DumpImportException $e) {
            $this->dumps->forget();
            $this->fail('dump', $e->getMessage());
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message])->redirectTo(route('home'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Tests\TestCase;
use ZipArchive;

/**
 * Runs against a real MySQL server and is skipped when none is reachable.
 * The database named in phpunit.xml gets emptied.
 */
class MigrationGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            DB::connection('mysql_temp')->getPdo();
        } catch (PDOException $e) {
            $this->markTestSkipped('Temporary MySQL database not available: '.$e->getMessage());
        }

        Storage::fake('local');
        $this->actingAs(User::factory()->create());
    }

    public function test_it_lists_the_tables_in_a_dump(): void
    {
        $this->upload($this->fixture());

        $this->postJson('/process')
            ->assertOk()
            ->assertExactJson(['tables' => ['comments', 'posts', 'users']]);

        $this->assertTemporaryDatabaseIsEmpty();
    }

    public function test_it_reports_invalid_sql_and_discards_the_dump(): void
    {
        $this->upload("CREATE TABLE `ok` (`id` int);\nTHIS IS NOT SQL;\n");

        $this->postJson('/process')->assertUnprocessable()->assertJsonValidationErrors('dump');

        $this->assertSame([], Storage::disk('local')->files('dumps'));
        $this->assertTemporaryDatabaseIsEmpty();
    }

    public function test_it_rejects_tables_that_are_not_in_the_dump(): void
    {
        $this->upload($this->fixture());

        $this->post('/generate', ['tables' => ['users', 'secrets']])->assertSessionHasErrors('tables');

        $this->assertTemporaryDatabaseIsEmpty();
    }

    public function test_it_downloads_migrations_for_the_selected_tables(): void
    {
        $this->upload($this->fixture());

        $response = $this->post('/generate', ['tables' => ['posts', 'users']])
            ->assertOk()
            ->assertDownload('migrations.zip');

        $migrations = $this->unzip($response->baseResponse->getFile()->getPathname());
        $names = implode("\n", array_keys($migrations));
        $code = implode("\n", $migrations);

        $this->assertStringContainsString('create_posts_table', $names);
        $this->assertStringContainsString('create_users_table', $names);
        $this->assertStringContainsString('add_foreign_keys_to_posts_table', $names);
        $this->assertStringNotContainsString('comments', $names);
        $this->assertStringContainsString("Schema::create('posts'", $code);
        $this->assertStringNotContainsString('mysql_temp', $code);
        $this->assertTemporaryDatabaseIsEmpty();
    }

    public function test_unusual_table_names_do_not_get_stuck_in_the_database(): void
    {
        $this->upload("CREATE TABLE `a.b` (`id` int);\nCREATE TABLE `c``d` (`id` int);\nCREATE VIEW `e.f` AS SELECT 1 AS `one`;\n");

        $this->postJson('/process')->assertOk()->assertExactJson(['tables' => ['a.b', 'c`d']]);

        $this->assertTemporaryDatabaseIsEmpty();
    }

    private function upload(string $sql): void
    {
        $this->post('/upload', ['dump' => UploadedFile::fake()->createWithContent('dump.sql', $sql)])
            ->assertOk();
    }

    private function fixture(): string
    {
        return file_get_contents(base_path('tests/Fixtures/blog.sql'));
    }

    /**
     * @return array<string, string> File contents keyed by name.
     */
    private function unzip(string $path): array
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        $files = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }

        $zip->close();

        return $files;
    }

    private function assertTemporaryDatabaseIsEmpty(): void
    {
        $database = DB::connection('mysql_temp')->getDatabaseName();

        $this->assertSame([], Schema::connection('mysql_temp')->getTableListing($database, schemaQualified: false));
    }
}

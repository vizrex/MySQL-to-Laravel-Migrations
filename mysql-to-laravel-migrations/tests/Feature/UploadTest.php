<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->actingAs(User::factory()->create());
    }

    public function test_a_file_is_required(): void
    {
        $this->post('/upload')->assertSessionHasErrors('dump');
    }

    public function test_only_sql_files_are_accepted(): void
    {
        $this->post('/upload', ['dump' => UploadedFile::fake()->create('shell.php', 1)])
            ->assertSessionHasErrors('dump');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_oversized_files_are_rejected(): void
    {
        config(['dumps.max_upload_kilobytes' => 10]);

        $this->post('/upload', ['dump' => UploadedFile::fake()->create('big.sql', 11)])
            ->assertSessionHasErrors('dump');
    }

    public function test_an_upload_is_stored_under_a_random_name(): void
    {
        $this->post('/upload', ['dump' => UploadedFile::fake()->create('blog.sql', 1)])->assertOk();

        $files = Storage::disk('local')->files('dumps');

        $this->assertCount(1, $files);
        $this->assertStringNotContainsString('blog', $files[0]);
        $this->assertSame($files[0], session('dump'));
    }

    public function test_a_new_upload_replaces_the_previous_one(): void
    {
        $this->post('/upload', ['dump' => UploadedFile::fake()->create('first.sql', 1)]);
        $first = session('dump');

        $this->post('/upload', ['dump' => UploadedFile::fake()->create('second.sql', 1)]);

        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists(session('dump'));
    }

    public function test_expired_uploads_are_deleted(): void
    {
        Storage::disk('local')->put('dumps/old.sql', '');
        touch(Storage::disk('local')->path('dumps/old.sql'), now()->subHours(25)->getTimestamp());

        $this->post('/upload', ['dump' => UploadedFile::fake()->create('new.sql', 1)]);

        Storage::disk('local')->assertMissing('dumps/old.sql');
    }

    public function test_processing_requires_an_upload(): void
    {
        $this->postJson('/process')->assertUnprocessable()->assertJsonValidationErrors('dump');
    }

    public function test_the_client_cannot_choose_which_file_is_processed(): void
    {
        $this->postJson('/process', ['localFileName' => '../../../.env', 'dump' => '../../../.env'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dump');
    }

    public function test_tables_must_be_selected(): void
    {
        $this->post('/generate')->assertSessionHasErrors('tables');
        $this->post('/generate', ['tables' => []])->assertSessionHasErrors('tables');
        $this->post('/generate', ['tables' => 'users'])->assertSessionHasErrors('tables');
        $this->post('/generate', ['tables' => ['a,b']])->assertSessionHasErrors('tables.0');
        $this->post('/generate', ['tables' => ['a.b']])->assertSessionHasErrors('tables.0');
    }

    public function test_generating_requires_an_upload(): void
    {
        $this->post('/generate', ['tables' => ['users']])
            ->assertRedirect('/home')
            ->assertSessionHasErrors('dump');
    }
}

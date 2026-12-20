<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/backups');
        File::deleteDirectory($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_backup_writes_every_table_as_gzipped_json_lines(): void
    {
        User::factory()->create(['email' => 'backup-me@example.com']);

        $this->artisan('simping:backup')->assertSuccessful();

        $files = File::glob($this->dir.'/simping-*.jsonl.gz');
        $this->assertCount(1, $files);
        $lines = array_filter(explode("\n", gzdecode(file_get_contents($files[0]))));
        $rows = array_map(fn ($l) => json_decode($l, true), $lines);
        $users = array_values(array_filter($rows, fn ($r) => $r['table'] === 'users'));
        $this->assertSame('backup-me@example.com', $users[0]['row']['email']);
        $this->assertNotEmpty(array_filter($rows, fn ($r) => $r['table'] === 'migrations'));
    }

    public function test_only_the_newest_seven_backups_are_kept(): void
    {
        File::ensureDirectoryExists($this->dir);
        foreach (range(1, 9) as $i) {
            touch($this->dir."/simping-2026-01-0{$i}-000000.jsonl.gz", now()->subDays(20 - $i)->getTimestamp());
        }

        $this->artisan('simping:backup')->assertSuccessful();

        $this->assertCount(7, File::glob($this->dir.'/simping-*.jsonl.gz'));
        $this->assertFileDoesNotExist($this->dir.'/simping-2026-01-01-000000.jsonl.gz');
    }

    public function test_backup_folder_is_closed_to_the_web(): void
    {
        $this->artisan('simping:backup')->assertSuccessful();

        $this->assertStringContainsString('Deny from all', file_get_contents($this->dir.'/.htaccess'));
    }
}

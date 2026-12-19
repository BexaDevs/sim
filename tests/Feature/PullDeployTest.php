<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class PullDeployTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = storage_path('framework/testing/pull-deploy');
        File::deleteDirectory($this->root);
        File::ensureDirectoryExists($this->root);
        config([
            'simping.deploy_repo' => 'acme/sim',
            'simping.deploy_token' => 'test-token',
            'simping.deploy_path' => $this->root,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    /** @param  array<string, string>  $files */
    private function zip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $bytes = file_get_contents($path);
        unlink($path);

        return $bytes;
    }

    private function artifact(int $id, string $sha, string $branch = 'main', bool $expired = false): array
    {
        return [
            'id' => $id,
            'name' => 'simping-build',
            'expired' => $expired,
            'archive_download_url' => "https://api.github.com/repos/acme/sim/actions/artifacts/{$id}/zip",
            'workflow_run' => ['head_branch' => $branch, 'head_sha' => $sha],
        ];
    }

    /** @param  array<int, array>  $artifacts */
    private function fakeGitHub(array $artifacts, string $zip = ''): void
    {
        Http::fake([
            'api.github.com/repos/acme/sim/actions/artifacts?*' => Http::response(['total_count' => count($artifacts), 'artifacts' => $artifacts]),
            'api.github.com/repos/acme/sim/actions/artifacts/*/zip' => Http::response($zip),
        ]);
    }

    public function test_does_nothing_without_a_token(): void
    {
        config(['simping.deploy_token' => null]);
        Http::fake();

        $this->artisan('simping:pull-deploy')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_installs_the_newest_main_build_and_queues_post_deploy(): void
    {
        $this->fakeGitHub([$this->artifact(7, 'abc123')], $this->zip([
            'app/New.php' => '<?php // new',
            'public/.htaccess' => 'RewriteEngine On',
        ]));

        $this->artisan('simping:pull-deploy')->assertSuccessful();

        $this->assertSame('<?php // new', File::get("{$this->root}/app/New.php"));
        $this->assertFileExists("{$this->root}/public/.htaccess");
        $this->assertSame('abc123', trim(File::get("{$this->root}/deploy/pending")));
        $this->assertSame('abc123', trim(File::get("{$this->root}/deploy/current")));
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-token')
            && str_contains($r->url(), 'name=simping-build'));
    }

    public function test_installs_files_whose_names_only_start_like_server_files(): void
    {
        $this->fakeGitHub([$this->artifact(7, 'abc123')], $this->zip([
            '.env.example' => 'APP_NAME=SimPing',
            'storage.txt' => 'x',
            'deployer/a.php' => 'y',
        ]));

        $this->artisan('simping:pull-deploy')->assertSuccessful();

        $this->assertFileExists("{$this->root}/.env.example");
        $this->assertFileExists("{$this->root}/deployer/a.php");
    }

    public function test_skips_a_build_that_is_already_deployed(): void
    {
        File::ensureDirectoryExists("{$this->root}/deploy");
        File::put("{$this->root}/deploy/current", 'abc123');
        $this->fakeGitHub([$this->artifact(7, 'abc123')], $this->zip(['app/New.php' => 'x']));

        $this->artisan('simping:pull-deploy')->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertFileDoesNotExist("{$this->root}/deploy/pending");
    }

    public function test_ignores_expired_builds_and_other_branches(): void
    {
        $this->fakeGitHub([$this->artifact(9, 'feat999', 'feat/x'), $this->artifact(8, 'old888', 'main', true)]);

        $this->artisan('simping:pull-deploy')->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertFileDoesNotExist("{$this->root}/deploy/pending");
    }

    public function test_refuses_a_build_that_writes_outside_the_app_or_over_server_files(): void
    {
        foreach (['../evil.php', '.env', 'storage/logs/x.log'] as $i => $bad) {
            File::deleteDirectory("{$this->root}/deploy");
            $this->fakeGitHub([$this->artifact(10 + $i, "bad{$i}")], $this->zip(['app/Ok.php' => 'ok', $bad => 'bad']));

            $this->artisan('simping:pull-deploy')->assertFailed();

            $this->assertFileDoesNotExist("{$this->root}/app/Ok.php", $bad);
            $this->assertFileDoesNotExist("{$this->root}/deploy/pending", $bad);
        }
        $this->assertFileDoesNotExist(dirname($this->root).'/evil.php');
        $this->assertFileDoesNotExist("{$this->root}/.env");
    }

    public function test_pull_deploy_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'simping:pull-deploy'));

        $this->assertSame('* * * * *', $event?->expression);
    }
}

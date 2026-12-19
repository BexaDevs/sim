<?php

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class PullApkTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/apk');
        File::deleteDirectory($this->dir);
        config(['simping.deploy_repo' => 'acme/sim', 'simping.deploy_token' => 'test-token']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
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

    private function fakeGitHub(string $sha, string $zip): void
    {
        Http::fake([
            'api.github.com/repos/acme/sim/actions/artifacts?*' => Http::response(['artifacts' => [[
                'id' => 5, 'name' => 'simping-apk', 'expired' => false,
                'archive_download_url' => 'https://api.github.com/repos/acme/sim/actions/artifacts/5/zip',
                'workflow_run' => ['head_branch' => 'main', 'head_sha' => $sha],
            ]]]),
            'api.github.com/repos/acme/sim/actions/artifacts/*/zip' => Http::response($zip),
        ]);
    }

    public function test_installs_newest_apk_and_sets_version_and_url(): void
    {
        $this->fakeGitHub('sha777', $this->zip(['simping.apk' => 'PK-apk-bytes', 'version.txt' => "1.0.7\n"]));

        $this->artisan('simping:pull-apk')->assertSuccessful();

        $this->assertSame('PK-apk-bytes', File::get("{$this->dir}/simping.apk"));
        $this->assertSame('sha777', trim(File::get("{$this->dir}/current")));
        $this->assertSame('1.0.7', Settings::get('latest_app_version'));
        $this->assertStringEndsWith('/download/simping.apk', Settings::get('apk_url'));
        $this->assertStringContainsString('APK 1.0.7 sha777', File::get(storage_path('logs/deploy.log')));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'name=simping-apk'));
    }

    public function test_same_sha_is_not_downloaded_again(): void
    {
        File::ensureDirectoryExists($this->dir);
        File::put("{$this->dir}/current", 'sha777');
        $this->fakeGitHub('sha777', $this->zip(['simping.apk' => 'x', 'version.txt' => '1.0.7']));

        $this->artisan('simping:pull-apk')->assertSuccessful();

        Http::assertSentCount(1);
    }

    public function test_bad_zips_are_refused_and_keep_old_file(): void
    {
        File::ensureDirectoryExists($this->dir);
        File::put("{$this->dir}/simping.apk", 'old');
        $bad = [
            ['version.txt' => '1.0.8'],                                           // no apk
            ['simping.apk' => 'x'],                                               // no version
            ['simping.apk' => 'x', 'version.txt' => '1.0.8; rm -rf'],             // version not a version
            ['simping.apk' => 'x', 'version.txt' => '1.0.8', '../evil.php' => 'x'], // unexpected entry
        ];
        foreach ($bad as $i => $files) {
            $this->fakeGitHub("bad{$i}", $this->zip($files));
            $this->artisan('simping:pull-apk')->assertFailed();
        }

        $this->assertSame('old', File::get("{$this->dir}/simping.apk"));
        $this->assertFileDoesNotExist("{$this->dir}/current");
        $this->assertFileDoesNotExist(base_path('evil.php'));
    }

    public function test_no_token_does_nothing(): void
    {
        config(['simping.deploy_token' => null]);
        Http::fake();

        $this->artisan('simping:pull-apk')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_download_serves_apk_with_android_mime(): void
    {
        File::ensureDirectoryExists($this->dir);
        File::put("{$this->dir}/simping.apk", 'PK-apk-bytes');

        $res = $this->get('/download/simping.apk')->assertOk();

        $this->assertSame('application/vnd.android.package-archive', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('simping.apk', $res->headers->get('Content-Disposition'));
    }

    public function test_download_404_without_apk(): void
    {
        $this->get('/download/simping.apk')->assertNotFound();
    }

    public function test_download_is_rate_limited(): void
    {
        File::ensureDirectoryExists($this->dir);
        File::put("{$this->dir}/simping.apk", 'x');
        for ($i = 0; $i < 20; $i++) {
            $this->get('/download/simping.apk');
        }

        $this->get('/download/simping.apk')->assertStatus(429);
    }
}
